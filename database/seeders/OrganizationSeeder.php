<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $managerRoleId = Role::where('code', 'manager')->value('id');
            $employeeRoleId = Role::where('code', 'employee')->value('id');

            // 1. Tạo danh mục chức vụ nghiệp vụ (FR-11)
            $posHead = Position::updateOrCreate(
                ['code' => 'CV-TP'],
                ['name' => 'Trưởng phòng', 'description' => 'Quản lý và điều hành phòng ban', 'is_active' => true]
            );
            $posDev = Position::updateOrCreate(
                ['code' => 'CV-KTV'],
                ['name' => 'Chuyên viên kỹ thuật', 'description' => 'Phát triển và vận hành hệ thống', 'is_active' => true]
            );
            $posSales = Position::updateOrCreate(
                ['code' => 'CV-KD'],
                ['name' => 'Chuyên viên kinh doanh', 'description' => 'Phát triển khách hàng và hợp đồng', 'is_active' => true]
            );

            // 2. Tạo 2 phòng ban (manager_id tạm null trước khi gán trưởng phòng)
            $techDept = Department::updateOrCreate(
                ['code' => 'PB-KT'],
                ['name' => 'Phòng Kỹ thuật', 'description' => 'Phụ trách phần mềm và hạ tầng', 'is_active' => true]
            );

            $salesDept = Department::updateOrCreate(
                ['code' => 'PB-KD'],
                ['name' => 'Phòng Kinh doanh', 'description' => 'Phụ trách tư vấn và chăm sóc khách hàng', 'is_active' => true]
            );

            // 3. Phòng Kỹ thuật: 1 Trưởng phòng + 2 Nhân viên
            $techManager = $this->createStaff(
                empCode: 'NV001',
                username: 'tp.kythuat',
                fullName: 'Nguyễn Văn An',
                email: 'an.nv@company.local',
                phone: '0901000001',
                roleId: $managerRoleId,
                departmentId: $techDept->id,
                positionId: $posHead->id
            );

            $this->createStaff(
                empCode: 'NV002',
                username: 'nv.kythuat1',
                fullName: 'Trần Thị Bình',
                email: 'binh.tt@company.local',
                phone: '0901000002',
                roleId: $employeeRoleId,
                departmentId: $techDept->id,
                positionId: $posDev->id
            );

            $this->createStaff(
                empCode: 'NV003',
                username: 'nv.kythuat2',
                fullName: 'Lê Minh Cường',
                email: 'cuong.lm@company.local',
                phone: '0901000003',
                roleId: $employeeRoleId,
                departmentId: $techDept->id,
                positionId: $posDev->id
            );

            // 4. Phòng Kinh doanh: 1 Trưởng phòng + 2 Nhân viên
            $salesManager = $this->createStaff(
                empCode: 'NV004',
                username: 'tp.kinhdoanh',
                fullName: 'Phạm Hoàng Dung',
                email: 'dung.ph@company.local',
                phone: '0901000004',
                roleId: $managerRoleId,
                departmentId: $salesDept->id,
                positionId: $posHead->id
            );

            $this->createStaff(
                empCode: 'NV005',
                username: 'nv.kinhdoanh1',
                fullName: 'Võ Quốc Em',
                email: 'em.vq@company.local',
                phone: '0901000005',
                roleId: $employeeRoleId,
                departmentId: $salesDept->id,
                positionId: $posSales->id
            );

            $this->createStaff(
                empCode: 'NV006',
                username: 'nv.kinhdoanh2',
                fullName: 'Đặng Thu Hà',
                email: 'ha.dt@company.local',
                phone: '0901000006',
                roleId: $employeeRoleId,
                departmentId: $salesDept->id,
                positionId: $posSales->id
            );

            // 5. Cập nhật Trưởng phòng thuộc chính phòng đó (BR-01)
            $techDept->update(['manager_id' => $techManager->id]);
            $salesDept->update(['manager_id' => $salesManager->id]);
        });
    }

    private function createStaff(
        string $empCode,
        string $username,
        string $fullName,
        string $email,
        string $phone,
        ?int $roleId,
        int $departmentId,
        int $positionId
    ): Employee {
        $user = User::updateOrCreate(
            ['username' => $username],
            [
                'name' => $fullName,
                'email' => $email,
                'password' => Hash::make('Password@123'),
                'role_id' => $roleId,
                'is_active' => true,
            ]
        );

        return Employee::updateOrCreate(
            ['employee_code' => $empCode],
            [
                'user_id' => $user->id,
                'department_id' => $departmentId,
                'position_id' => $positionId,
                'full_name' => $fullName,
                'work_email' => $email,
                'phone' => $phone,
                'status' => 'active',
                'joined_at' => now()->toDateString(),
            ]
        );
    }
}