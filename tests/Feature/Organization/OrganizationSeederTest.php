<?php

namespace Tests\Feature\Organization;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class OrganizationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_13_14_15_17_32_organization_seeder_is_idempotent_and_uses_uppercase_role_codes(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $this->assertSame(3, Position::query()->count());
        $this->assertSame(2, Department::query()->count());
        $this->assertSame(6, Employee::query()->count());
        $this->assertSame(6, User::query()->count());

        $techManagerUser = User::query()->where('username', 'tp.kythuat')->firstOrFail();
        $originalPasswordHash = $techManagerUser->password;
        $this->assertTrue($techManagerUser->hasRole(RoleCode::MANAGER));

        // ORG-17: Every seeded department manager belongs to their own department (BR-01)
        foreach (Department::query()->with('manager.user.role')->get() as $department) {
            $this->assertNotNull($department->manager_employee_id);
            $this->assertSame($department->id, $department->manager->department_id);
            $this->assertTrue($department->manager->user->hasRole(RoleCode::MANAGER));
            $this->assertTrue($department->manager->is_active);
        }

        // ORG-15 / ORG-32: Running seeder multiple times does not create duplicates or overwrite credentials
        $this->seed(OrganizationSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $this->assertSame(3, Position::query()->count());
        $this->assertSame(2, Department::query()->count());
        $this->assertSame(6, Employee::query()->count());
        $this->assertSame(6, User::query()->count());
        $this->assertSame($originalPasswordHash, $techManagerUser->fresh()->password);
    }

    public function test_org_16_34_organization_seeder_does_not_seed_demo_data_in_production(): void
    {
        $this->seed(RoleSeeder::class);

        $this->app->detectEnvironment(static fn (): string => 'production');
        (new OrganizationSeeder)->run();

        $this->assertSame(0, Position::query()->count());
        $this->assertSame(0, Department::query()->count());
        $this->assertSame(0, Employee::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_database_seeder_runs_role_and_organization_seeders_in_testing_environment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('roles', 4);
        $this->assertSame(3, Position::query()->count());
        $this->assertSame(2, Department::query()->count());
        $this->assertSame(6, Employee::query()->count());
        $this->assertGreaterThanOrEqual(6, User::query()->count());
    }

    public function test_org_23_rejects_existing_user_with_wrong_role_without_mutating_role(): void
    {
        $this->seed(RoleSeeder::class);

        $existingUser = User::factory()->employee()->create([
            'username' => 'tp.kythuat',
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException for role conflict on tp.kythuat.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('tp.kythuat', $exception->getMessage());
        }

        $existingUser->refresh()->load('role');
        $this->assertTrue($existingUser->hasRole(RoleCode::EMPLOYEE));
        $this->assertSame(0, Department::query()->count());
        $this->assertSame(0, Employee::query()->count());
        $this->assertSame(1, User::query()->count());
    }

    public function test_org_24_rejects_existing_employee_in_different_department(): void
    {
        $this->seed(RoleSeeder::class);

        $otherDept = Department::query()->create([
            'code' => 'PB-KHAC',
            'name' => 'Phòng Khác',
            'is_active' => true,
        ]);
        $posHead = Position::query()->create([
            'code' => 'CV-TP',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);
        $user = User::factory()->manager()->create([
            'username' => 'tp.kythuat',
        ]);
        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'department_id' => $otherDept->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV001',
            'full_name' => 'Nhân sự Phòng Khác',
            'work_email' => 'nv001.other@company.local',
            'is_active' => true,
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException for department conflict on NV001.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('NV001', $exception->getMessage());
        }

        $this->assertSame($otherDept->id, $employee->fresh()->department_id);
        $this->assertNull($otherDept->fresh()->manager_employee_id);
        $this->assertDatabaseMissing('departments', ['code' => 'PB-KT']);
    }

    public function test_org_25_rejects_existing_employee_linked_to_another_user_without_overwriting_user_id(): void
    {
        $this->seed(RoleSeeder::class);

        $techDept = Department::query()->create([
            'code' => 'PB-KT',
            'name' => 'Phòng Kỹ thuật',
            'is_active' => true,
        ]);
        $posHead = Position::query()->create([
            'code' => 'CV-TP',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);
        $otherUser = User::factory()->manager()->create([
            'username' => 'other.manager',
        ]);
        $employee = Employee::query()->create([
            'user_id' => $otherUser->id,
            'department_id' => $techDept->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV001',
            'full_name' => 'Nhân sự đã liên kết',
            'work_email' => 'nv001.linked@company.local',
            'is_active' => true,
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException for user_id mismatch on NV001.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('NV001', $exception->getMessage());
        }

        $this->assertSame($otherUser->id, $employee->fresh()->user_id);
        $this->assertDatabaseMissing('users', ['username' => 'tp.kythuat']);
        $this->assertNull($techDept->fresh()->manager_employee_id);
    }

    public function test_org_26_rejects_existing_user_already_linked_to_different_employee(): void
    {
        $this->seed(RoleSeeder::class);

        $techDept = Department::query()->create([
            'code' => 'PB-KT',
            'name' => 'Phòng Kỹ thuật',
            'is_active' => true,
        ]);
        $posHead = Position::query()->create([
            'code' => 'CV-TP',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);
        $user = User::factory()->manager()->create([
            'username' => 'tp.kythuat',
        ]);
        Employee::query()->create([
            'user_id' => $user->id,
            'department_id' => $techDept->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV999',
            'full_name' => 'Nhân sự hiện hữu',
            'work_email' => 'nv999@company.local',
            'is_active' => true,
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException for user already linked to NV999.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('NV999', $exception->getMessage());
        }

        $this->assertDatabaseMissing('employees', ['employee_code' => 'NV001']);
        $this->assertNull($techDept->fresh()->manager_employee_id);
    }

    public function test_org_27_rejects_inactive_employee_and_does_not_appoint_manager(): void
    {
        $this->seed(RoleSeeder::class);

        $techDept = Department::query()->create([
            'code' => 'PB-KT',
            'name' => 'Phòng Kỹ thuật',
            'is_active' => true,
        ]);
        $posHead = Position::query()->create([
            'code' => 'CV-TP',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);
        $user = User::factory()->manager()->create([
            'username' => 'tp.kythuat',
        ]);
        $inactiveEmployee = Employee::query()->create([
            'user_id' => $user->id,
            'department_id' => $techDept->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV001',
            'full_name' => 'Nhân sự nghỉ việc',
            'work_email' => 'nv001.inactive@company.local',
            'is_active' => false,
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException for inactive employee NV001.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('inactive', $exception->getMessage());
        }

        $this->assertFalse($inactiveEmployee->fresh()->is_active);
        $this->assertNull($techDept->fresh()->manager_employee_id);
    }

    public function test_org_28_rejects_inactive_user_without_reactivating_or_appointing(): void
    {
        $this->seed(RoleSeeder::class);

        $lockedUser = User::factory()->manager()->inactive()->create([
            'username' => 'tp.kythuat',
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException for inactive user tp.kythuat.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('inactive', $exception->getMessage());
        }

        $this->assertFalse($lockedUser->fresh()->is_active);
        $this->assertSame(0, Department::query()->count());
        $this->assertSame(0, Employee::query()->count());
    }

    public function test_org_29_preserves_existing_valid_department_manager(): void
    {
        $this->seed(RoleSeeder::class);

        $techDept = Department::query()->create([
            'code' => 'PB-KT',
            'name' => 'Phòng Kỹ thuật',
            'is_active' => true,
        ]);
        $posHead = Position::query()->create([
            'code' => 'CV-TP',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);
        $existingManagerUser = User::factory()->manager()->create([
            'username' => 'tp.kythuat.hienhuu',
        ]);
        $existingManager = Employee::query()->create([
            'user_id' => $existingManagerUser->id,
            'department_id' => $techDept->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV099',
            'full_name' => 'Trưởng phòng Hiện Hữu',
            'work_email' => 'nv099@company.local',
            'is_active' => true,
        ]);
        $techDept->forceFill(['manager_employee_id' => $existingManager->id])->save();

        (new OrganizationSeeder)->run();

        $this->assertSame($existingManager->id, $techDept->fresh()->manager_employee_id);
        $this->assertSame(2, Department::query()->count());
        $this->assertNotNull(Department::query()->where('code', 'PB-KD')->firstOrFail()->manager_employee_id);
    }

    public function test_org_30_rejects_employee_who_already_manages_another_department(): void
    {
        $this->seed(RoleSeeder::class);

        $techDept = Department::query()->create([
            'code' => 'PB-KT',
            'name' => 'Phòng Kỹ thuật',
            'is_active' => true,
        ]);
        $otherDept = Department::query()->create([
            'code' => 'PB-KHAC',
            'name' => 'Phòng Khác',
            'is_active' => true,
        ]);
        $posHead = Position::query()->create([
            'code' => 'CV-TP',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);
        $user = User::factory()->manager()->create([
            'username' => 'tp.kythuat',
        ]);
        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'department_id' => $techDept->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV001',
            'full_name' => 'Nguyễn Văn An',
            'work_email' => 'an.nv@company.local',
            'is_active' => true,
        ]);
        $otherDept->forceFill(['manager_employee_id' => $employee->id])->save();

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException because NV001 already manages PB-KHAC.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('already manages another department', $exception->getMessage());
        }

        $this->assertNull($techDept->fresh()->manager_employee_id);
        $this->assertSame($employee->id, $otherDept->fresh()->manager_employee_id);
    }

    public function test_org_31_rolls_back_entire_transaction_without_orphan_records_on_mid_run_conflict(): void
    {
        $this->seed(RoleSeeder::class);

        // Pre-seed a conflicting second-department manager user so PB-KT succeeds first, then PB-KD fails.
        $conflictingSalesUser = User::factory()->employee()->create([
            'username' => 'tp.kinhdoanh',
        ]);

        try {
            (new OrganizationSeeder)->run();
            $this->fail('Expected RuntimeException on mid-run conflict for tp.kinhdoanh.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('tp.kinhdoanh', $exception->getMessage());
        }

        // Entire transaction must have rolled back — zero partial PB-KT / NV001 / tp.kythuat records left behind.
        $this->assertSame(0, Position::query()->count());
        $this->assertSame(0, Department::query()->count());
        $this->assertSame(0, Employee::query()->count());
        $this->assertSame(1, User::query()->count());
        $this->assertTrue($conflictingSalesUser->fresh()->hasRole(RoleCode::EMPLOYEE));
    }

    public function test_org_33_re_running_seeder_preserves_existing_user_security_attributes(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $managerUser = User::query()->where('username', 'tp.kythuat')->firstOrFail();
        $managerUser->forceFill([
            'password' => 'CustomSecure#Pass2026',
            'must_change_password' => false,
            'session_version' => 3,
        ])->save();

        $originalRoleId = $managerUser->role_id;
        $originalHash = $managerUser->fresh()->password;

        $this->seed(OrganizationSeeder::class);

        $reloaded = $managerUser->fresh();
        $this->assertSame($originalRoleId, $reloaded->role_id);
        $this->assertSame($originalHash, $reloaded->password);
        $this->assertTrue(Hash::check('CustomSecure#Pass2026', $reloaded->password));
        $this->assertFalse($reloaded->must_change_password);
        $this->assertSame(3, $reloaded->session_version);
        $this->assertTrue($reloaded->is_active);
    }
}
