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
     * Director and Manager can access the department tasks module.
     * ADMIN and EMPLOYEE do not have access to this business workflow (BR-02).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(RoleCode::DIRECTOR, RoleCode::MANAGER);
    }

    /**
     * Director views all department tasks; Manager views only their own active department's tasks.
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
     * Only the Director can assign new department-level tasks (FR-19).
     */
    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::DIRECTOR);
    }

    /**
     * Only the active Manager of the assigned active department can accept a task,
     * and only while it is PENDING_ACCEPTANCE (FR-20, BR-10).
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
     * Verify whether the given user is the active appointed manager of an active department (BR-01).
     */
    private function isManagerOfDepartment(User $user, int $departmentId): bool
    {
        return Department::query()
            ->join('employees', 'departments.manager_employee_id', '=', 'employees.id')
            ->where('departments.id', $departmentId)
            ->where('departments.is_active', true)
            ->where('employees.department_id', $departmentId)
            ->where('employees.user_id', $user->id)
            ->where('employees.is_active', true)
            ->exists();
    }
}
