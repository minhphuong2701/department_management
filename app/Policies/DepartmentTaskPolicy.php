<?php

namespace App\Policies;

use App\Enums\DepartmentTaskStatus;
use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\User;

class DepartmentTaskPolicy
{
    /**
     * Cho phép Giám đốc và Trưởng phòng truy cập module nhiệm vụ phòng ban.
     * ADMIN và EMPLOYEE không có quyền thao tác luồng nghiệp vụ này (BR-02).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(RoleCode::DIRECTOR, RoleCode::MANAGER);
    }

    /**
     * Giám đốc xem toàn bộ nhiệm vụ; Trưởng phòng chỉ xem nhiệm vụ thuộc phòng ban đang quản lý.
     */
    public function view(User $user, DepartmentTask $departmentTask): bool
    {
        if ($user->hasRole(RoleCode::DIRECTOR)) {
            return true;
        }

        if ($user->hasRole(RoleCode::MANAGER)) {
            return $this->isManagerOfDepartment($user, (int) $departmentTask->department_id);
        }

        return false;
    }

    /**
     * Chỉ Giám đốc mới có quyền giao nhiệm vụ cấp phòng ban mới (FR-19).
     */
    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::DIRECTOR);
    }

    /**
     * Chỉ Trưởng phòng hợp lệ của phòng ban được giao mới được tiếp nhận nhiệm vụ
     * khi nhiệm vụ đang ở trạng thái PENDING_ACCEPTANCE (FR-20, BR-10).
     */
    public function accept(User $user, DepartmentTask $departmentTask): bool
    {
        if (! $user->hasRole(RoleCode::MANAGER)) {
            return false;
        }

        if ($departmentTask->status !== DepartmentTaskStatus::PENDING_ACCEPTANCE) {
            return false;
        }

        return $this->isManagerOfDepartment($user, (int) $departmentTask->department_id);
    }

    /**
     * Xác minh người dùng có phải là Trưởng phòng đang hoạt động của phòng ban đang hoạt động hay không (BR-01).
     */
    private function isManagerOfDepartment(User $user, int $departmentId): bool
    {
        return Department::query()
            ->eligibleForTaskAssignment()
            ->whereKey($departmentId)
            ->whereHas('manager', static fn ($employeeQuery) => $employeeQuery->where('employees.user_id', $user->id))
            ->exists();
    }
}
