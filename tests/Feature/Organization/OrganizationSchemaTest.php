<?php

namespace Tests\Feature\Organization;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrganizationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_01_to_04_organization_tables_and_columns_match_erd_2_1(): void
    {
        $this->assertTrue(Schema::hasTable('positions'));
        $this->assertTrue(Schema::hasTable('departments'));
        $this->assertTrue(Schema::hasTable('employees'));

        $this->assertTrue(Schema::hasColumns('positions', [
            'id',
            'code',
            'name',
            'description',
            'is_active',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('departments', [
            'id',
            'code',
            'name',
            'description',
            'manager_employee_id',
            'is_active',
            'created_at',
            'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('departments', 'manager_id'));

        $this->assertTrue(Schema::hasColumns('employees', [
            'id',
            'user_id',
            'employee_code',
            'full_name',
            'work_email',
            'phone',
            'department_id',
            'position_id',
            'is_active',
            'created_at',
            'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('employees', 'status'));
    }

    public function test_org_11_foreign_keys_are_enforced_across_organization_tables(): void
    {
        $position = Position::query()->create(['code' => 'CV-01', 'name' => 'Kỹ sư']);
        $department = Department::query()->create(['code' => 'PB-01', 'name' => 'Phòng Công nghệ']);

        // Invalid department_id rejected
        $failedDeptFk = false;
        try {
            Employee::query()->create([
                'employee_code' => 'NV-BAD-DEPT',
                'full_name' => 'Test User',
                'department_id' => 999999,
                'position_id' => $position->id,
            ]);
        } catch (QueryException) {
            $failedDeptFk = true;
        }
        $this->assertTrue($failedDeptFk, 'Expected FK violation for invalid department_id');

        // Invalid position_id rejected
        $failedPosFk = false;
        try {
            Employee::query()->create([
                'employee_code' => 'NV-BAD-POS',
                'full_name' => 'Test User',
                'department_id' => $department->id,
                'position_id' => 999999,
            ]);
        } catch (QueryException) {
            $failedPosFk = true;
        }
        $this->assertTrue($failedPosFk, 'Expected FK violation for invalid position_id');

        // Invalid manager_employee_id rejected
        $failedManagerFk = false;
        try {
            $department->update(['manager_employee_id' => 999999]);
        } catch (QueryException) {
            $failedManagerFk = true;
        }
        $this->assertTrue($failedManagerFk, 'Expected FK violation for invalid manager_employee_id');
    }

    public function test_org_12_unique_constraints_are_enforced(): void
    {
        $position = Position::query()->create(['code' => 'CV-UQ', 'name' => 'Chuyên viên']);
        $department = Department::query()->create(['code' => 'PB-UQ', 'name' => 'Phòng Nhân sự']);
        $user = User::factory()->employee()->create();

        Employee::query()->create([
            'user_id' => $user->id,
            'employee_code' => 'NV-UQ-01',
            'full_name' => 'Nhân viên 1',
            'work_email' => 'nv1@workvia.local',
            'department_id' => $department->id,
            'position_id' => $position->id,
        ]);

        // Duplicate employee_code rejected
        $dupCode = false;
        try {
            Employee::query()->create([
                'employee_code' => 'NV-UQ-01',
                'full_name' => 'Nhân viên trùng mã',
                'department_id' => $department->id,
                'position_id' => $position->id,
            ]);
        } catch (QueryException) {
            $dupCode = true;
        }
        $this->assertTrue($dupCode);

        // Duplicate user_id rejected (1:0..1)
        $dupUser = false;
        try {
            Employee::query()->create([
                'user_id' => $user->id,
                'employee_code' => 'NV-UQ-02',
                'full_name' => 'Nhân viên trùng user',
                'department_id' => $department->id,
                'position_id' => $position->id,
            ]);
        } catch (QueryException) {
            $dupUser = true;
        }
        $this->assertTrue($dupUser);

        // Duplicate department code rejected
        $dupDept = false;
        try {
            Department::query()->create(['code' => 'PB-UQ', 'name' => 'Phòng khác']);
        } catch (QueryException) {
            $dupDept = true;
        }
        $this->assertTrue($dupDept);
    }
}
