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

class OrganizationSeeder extends Seeder
{
    /**
     * Seed sample positions, departments, employees, and manager appointments
     * for local/testing environments only (FR-10..FR-14, BR-01).
     *
     * Idempotent: never duplicates records and never overwrites existing user credentials.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function (): void {
            $managerRole = Role::query()->where('code', RoleCode::MANAGER->value)->firstOrFail();
            $employeeRole = Role::query()->where('code', RoleCode::EMPLOYEE->value)->firstOrFail();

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
            $techManager = $this->seedStaff(
                empCode: 'NV001',
                username: 'tp.kythuat',
                fullName: 'Nguyễn Văn An',
                workEmail: 'an.nv@company.local',
                phone: '0901000001',
                roleId: $managerRole->id,
                departmentId: $techDept->id,
                positionId: $posHead->id,
            );

            $this->seedStaff(
                empCode: 'NV002',
                username: 'nv.kythuat1',
                fullName: 'Trần Thị Bình',
                workEmail: 'binh.tt@company.local',
                phone: '0901000002',
                roleId: $employeeRole->id,
                departmentId: $techDept->id,
                positionId: $posDev->id,
            );

            $this->seedStaff(
                empCode: 'NV003',
                username: 'nv.kythuat2',
                fullName: 'Lê Minh Cường',
                workEmail: 'cuong.lm@company.local',
                phone: '0901000003',
                roleId: $employeeRole->id,
                departmentId: $techDept->id,
                positionId: $posDev->id,
            );

            // 4. Sales Department: 1 Manager + 2 Employees
            $salesManager = $this->seedStaff(
                empCode: 'NV004',
                username: 'tp.kinhdoanh',
                fullName: 'Phạm Hoàng Dung',
                workEmail: 'dung.ph@company.local',
                phone: '0901000004',
                roleId: $managerRole->id,
                departmentId: $salesDept->id,
                positionId: $posHead->id,
            );

            $this->seedStaff(
                empCode: 'NV005',
                username: 'nv.kinhdoanh1',
                fullName: 'Võ Quốc Em',
                workEmail: 'em.vq@company.local',
                phone: '0901000005',
                roleId: $employeeRole->id,
                departmentId: $salesDept->id,
                positionId: $posSales->id,
            );

            $this->seedStaff(
                empCode: 'NV006',
                username: 'nv.kinhdoanh2',
                fullName: 'Đặng Thu Hà',
                workEmail: 'ha.dt@company.local',
                phone: '0901000006',
                roleId: $employeeRole->id,
                departmentId: $salesDept->id,
                positionId: $posSales->id,
            );

            // 5. Appoint department managers belonging to their respective departments (BR-01)
            if ($techDept->manager_employee_id === null) {
                $techDept->forceFill(['manager_employee_id' => $techManager->id])->save();
            }

            if ($salesDept->manager_employee_id === null) {
                $salesDept->forceFill(['manager_employee_id' => $salesManager->id])->save();
            }
        });
    }

    private function seedStaff(
        string $empCode,
        string $username,
        string $fullName,
        string $workEmail,
        string $phone,
        int $roleId,
        int $departmentId,
        int $positionId,
    ): Employee {
        $user = User::query()->where('username', $username)->first();

        if (! ($user instanceof User)) {
            $envPassword = env('DEV_ORGANIZATION_USER_PASSWORD');
            $seedPassword = is_string($envPassword) && trim($envPassword) !== ''
                ? trim($envPassword)
                : Str::random(24);

            // User model casts 'password' => 'hashed', so plaintext is hashed once (no double hashing).
            $user = new User;
            $user->forceFill([
                'role_id' => $roleId,
                'username' => $username,
                'password' => $seedPassword,
                'is_active' => true,
                'must_change_password' => true,
                'session_version' => 1,
            ])->save();
        }

        return Employee::query()->firstOrCreate(
            ['employee_code' => $empCode],
            [
                'user_id' => $user->id,
                'department_id' => $departmentId,
                'position_id' => $positionId,
                'full_name' => $fullName,
                'work_email' => $workEmail,
                'phone' => $phone,
                'is_active' => true,
            ]
        );
    }
}
