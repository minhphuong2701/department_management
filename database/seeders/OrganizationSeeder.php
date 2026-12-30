<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrganizationSeeder extends Seeder
{
    /**
     * Seed sample positions, departments, employees, and manager appointments
     * for local/testing environments only (FR-10..FR-14, BR-01, BR-02, BR-09).
     *
     * Idempotent and fail-safe: validates existing records before reusing them,
     * never overwrites existing credentials or business data, and rolls back the
     * entire transaction on any integrity conflict.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function (): void {
            // 1. Sample business positions (FR-11)
            $posHead = Position::query()->firstOrCreate(
                ['code' => 'CV-TP'],
                ['name' => 'Trưởng phòng', 'description' => 'Quản lý và điều hành phòng ban', 'is_active' => true]
            );
            $posDev = Position::query()->firstOrCreate(
                ['code' => 'CV-KTV'],
                ['name' => 'Chuyên viên kỹ thuật', 'description' => 'Phát triển và vận hành hệ thống', 'is_active' => true]
            );
            $posSales = Position::query()->firstOrCreate(
                ['code' => 'CV-KD'],
                ['name' => 'Chuyên viên kinh doanh', 'description' => 'Phát triển khách hàng và hợp đồng', 'is_active' => true]
            );

            // 2. Sample departments (manager_employee_id nullable until manager is appointed)
            $techDept = Department::query()->firstOrCreate(
                ['code' => 'PB-KT'],
                ['name' => 'Phòng Kỹ thuật', 'description' => 'Phụ trách phần mềm và hạ tầng', 'is_active' => true]
            );
            $salesDept = Department::query()->firstOrCreate(
                ['code' => 'PB-KD'],
                ['name' => 'Phòng Kinh doanh', 'description' => 'Phụ trách tư vấn và chăm sóc khách hàng', 'is_active' => true]
            );

            // 3. Technical Department: 1 Manager + 2 Employees
            $techManager = $this->resolveSeedEmployee(
                empCode: 'NV001',
                username: 'tp.kythuat',
                fullName: 'Nguyễn Văn An',
                workEmail: 'an.nv@company.local',
                phone: '0901000001',
                expectedRole: RoleCode::MANAGER,
                departmentId: $techDept->id,
                positionId: $posHead->id,
            );

            $this->resolveSeedEmployee(
                empCode: 'NV002',
                username: 'nv.kythuat1',
                fullName: 'Trần Thị Bình',
                workEmail: 'binh.tt@company.local',
                phone: '0901000002',
                expectedRole: RoleCode::EMPLOYEE,
                departmentId: $techDept->id,
                positionId: $posDev->id,
            );

            $this->resolveSeedEmployee(
                empCode: 'NV003',
                username: 'nv.kythuat2',
                fullName: 'Lê Minh Cường',
                workEmail: 'cuong.lm@company.local',
                phone: '0901000003',
                expectedRole: RoleCode::EMPLOYEE,
                departmentId: $techDept->id,
                positionId: $posDev->id,
            );

            // 4. Sales Department: 1 Manager + 2 Employees
            $salesManager = $this->resolveSeedEmployee(
                empCode: 'NV004',
                username: 'tp.kinhdoanh',
                fullName: 'Phạm Hoàng Dung',
                workEmail: 'dung.ph@company.local',
                phone: '0901000004',
                expectedRole: RoleCode::MANAGER,
                departmentId: $salesDept->id,
                positionId: $posHead->id,
            );

            $this->resolveSeedEmployee(
                empCode: 'NV005',
                username: 'nv.kinhdoanh1',
                fullName: 'Võ Quốc Em',
                workEmail: 'em.vq@company.local',
                phone: '0901000005',
                expectedRole: RoleCode::EMPLOYEE,
                departmentId: $salesDept->id,
                positionId: $posSales->id,
            );

            $this->resolveSeedEmployee(
                empCode: 'NV006',
                username: 'nv.kinhdoanh2',
                fullName: 'Đặng Thu Hà',
                workEmail: 'ha.dt@company.local',
                phone: '0901000006',
                expectedRole: RoleCode::EMPLOYEE,
                departmentId: $salesDept->id,
                positionId: $posSales->id,
            );

            // 5. Appoint department managers after verifying all BR-01/ERD integrity rules
            $this->appointManagerIfEligible($techDept, $techManager, $posHead->id);
            $this->appointManagerIfEligible($salesDept, $salesManager, $posHead->id);
        });
    }

    private function resolveSeedEmployee(
        string $empCode,
        string $username,
        string $fullName,
        string $workEmail,
        string $phone,
        RoleCode $expectedRole,
        int $departmentId,
        int $positionId,
    ): Employee {
        $existingEmployee = Employee::query()
            ->with('user.role')
            ->where('employee_code', $empCode)
            ->first();

        if ($existingEmployee instanceof Employee) {
            $this->validateExistingEmployee($existingEmployee, $departmentId, $positionId);
            $user = $this->resolveSeedUser($username, $expectedRole, $existingEmployee);

            if ($existingEmployee->user_id !== $user->id) {
                throw new RuntimeException(
                    "OrganizationSeeder conflict: employee '{$empCode}' is already linked to a different user account."
                );
            }

            return $existingEmployee;
        }

        $user = $this->resolveSeedUser($username, $expectedRole, null);

        return Employee::query()->create([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'position_id' => $positionId,
            'employee_code' => $empCode,
            'full_name' => $fullName,
            'work_email' => $workEmail,
            'phone' => $phone,
            'is_active' => true,
        ]);
    }

    private function validateExistingEmployee(
        Employee $employee,
        int $expectedDepartmentId,
        int $expectedPositionId,
    ): void {
        if ($employee->department_id !== $expectedDepartmentId) {
            throw new RuntimeException(
                "OrganizationSeeder conflict: employee '{$employee->employee_code}' belongs to a different department."
            );
        }

        if ($employee->position_id !== $expectedPositionId) {
            throw new RuntimeException(
                "OrganizationSeeder conflict: employee '{$employee->employee_code}' has an incompatible position."
            );
        }

        if (! $employee->is_active) {
            throw new RuntimeException(
                "OrganizationSeeder conflict: employee '{$employee->employee_code}' is inactive."
            );
        }
    }

    private function resolveSeedUser(
        string $username,
        RoleCode $expectedRole,
        ?Employee $expectedEmployee,
    ): User {
        $user = User::query()
            ->with(['role', 'employee'])
            ->where('username', $username)
            ->first();

        if ($user instanceof User) {
            if (! $user->hasRole($expectedRole)) {
                throw new RuntimeException(
                    "OrganizationSeeder conflict: user '{$username}' does not have expected role '{$expectedRole->value}'."
                );
            }

            if (! $user->is_active) {
                throw new RuntimeException(
                    "OrganizationSeeder conflict: user '{$username}' is inactive or locked."
                );
            }

            $linkedEmployee = $user->employee;
            if ($linkedEmployee instanceof Employee) {
                if (! ($expectedEmployee instanceof Employee) || $linkedEmployee->id !== $expectedEmployee->id) {
                    throw new RuntimeException(
                        "OrganizationSeeder conflict: user '{$username}' is already linked to another employee ('{$linkedEmployee->employee_code}')."
                    );
                }
            }

            return $user;
        }

        $role = Role::query()->where('code', $expectedRole->value)->firstOrFail();

        $envPassword = env('DEV_ORGANIZATION_USER_PASSWORD');
        $seedPassword = is_string($envPassword) && trim($envPassword) !== ''
            ? trim($envPassword)
            : Str::random(24);

        // User model casts 'password' => 'hashed', so plaintext is hashed once (no double hashing).
        $user = new User;
        $user->forceFill([
            'role_id' => $role->id,
            'username' => $username,
            'password' => $seedPassword,
            'is_active' => true,
            'must_change_password' => true,
            'session_version' => 1,
        ])->save();

        return $user->load('role');
    }

    private function appointManagerIfEligible(
        Department $department,
        Employee $candidateManager,
        int $expectedPositionId,
    ): void {
        $department->refresh();
        $department->load('manager.user.role');

        if (! $department->is_active) {
            throw new RuntimeException(
                "OrganizationSeeder conflict: department '{$department->code}' is inactive."
            );
        }

        if ($department->manager_employee_id !== null) {
            $currentManager = $department->manager;

            if (
                ! ($currentManager instanceof Employee)
                || $currentManager->department_id !== $department->id
                || ! $currentManager->is_active
                || ! ($currentManager->user instanceof User)
                || ! $currentManager->user->is_active
                || ! $currentManager->user->hasRole(RoleCode::MANAGER)
            ) {
                throw new RuntimeException(
                    "OrganizationSeeder conflict: department '{$department->code}' has an invalid existing manager assignment."
                );
            }

            return;
        }

        $candidateManager->loadMissing('user.role');

        if (
            ! $candidateManager->exists
            || $candidateManager->department_id !== $department->id
            || ! $candidateManager->is_active
            || $candidateManager->position_id !== $expectedPositionId
            || ! ($candidateManager->user instanceof User)
            || ! $candidateManager->user->is_active
            || ! $candidateManager->user->hasRole(RoleCode::MANAGER)
        ) {
            throw new RuntimeException(
                "OrganizationSeeder conflict: employee '{$candidateManager->employee_code}' is not eligible to manage department '{$department->code}'."
            );
        }

        $alreadyManagesAnotherDepartment = Department::query()
            ->where('manager_employee_id', $candidateManager->id)
            ->where('id', '!=', $department->id)
            ->exists();

        if ($alreadyManagesAnotherDepartment) {
            throw new RuntimeException(
                "OrganizationSeeder conflict: employee '{$candidateManager->employee_code}' already manages another department."
            );
        }

        $department->forceFill(['manager_employee_id' => $candidateManager->id])->save();
    }
}
