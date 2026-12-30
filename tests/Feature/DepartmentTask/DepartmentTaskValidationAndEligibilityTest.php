<?php

namespace Tests\Feature\DepartmentTask;

use App\Enums\DepartmentTaskStatus;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\Employee;
use App\Models\Position;
use App\Models\TaskHistory;
use App\Models\User;
use App\Services\Task\DepartmentTaskService;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class DepartmentTaskValidationAndEligibilityTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    private User $director;

    private User $managerUser;

    private Position $posHead;

    private Department $eligibleDepartment;

    private Employee $managerEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->director = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'director.dt31',
        ]);
        $this->managerUser = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'manager.dt31',
        ]);
        $this->posHead = Position::query()->create([
            'code' => 'CV-TP-31',
            'name' => 'Trưởng phòng 31',
            'is_active' => true,
        ]);
        $this->eligibleDepartment = Department::query()->create([
            'code' => 'PB-ELIGIBLE',
            'name' => 'Phòng Đủ Điều Kiện',
            'is_active' => true,
        ]);
        $this->managerEmployee = Employee::query()->create([
            'user_id' => $this->managerUser->id,
            'department_id' => $this->eligibleDepartment->id,
            'position_id' => $this->posHead->id,
            'employee_code' => 'NV-31-01',
            'full_name' => 'Trưởng phòng Hợp Lệ',
            'work_email' => 'tp31@company.local',
            'is_active' => true,
        ]);
        $this->eligibleDepartment->forceFill([
            'manager_employee_id' => $this->managerEmployee->id,
        ])->save();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function freezeVietnamTime(string $vietnamDateTime): void
    {
        $utc = CarbonImmutable::parse($vietnamDateTime, 'Asia/Ho_Chi_Minh')->utc();
        Carbon::setTestNow($utc);
        CarbonImmutable::setTestNow($utc);
    }

    public function test_dt_31_to_35_and_38_timezone_aware_deadline_validation(): void
    {
        // Freeze time at 30/12/2026 15:00 Vietnam (08:00 UTC)
        $this->freezeVietnamTime('2026-12-30 15:00:00');

        // DT-31: 12:00 Vietnam = 05:00 UTC (overdue in VN, even though '12:00' > '08:00' as UTC string)
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-31 Overdue VN deadline',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'start_at' => '',
                'deadline_at' => '2026-12-30T12:00',
            ])
            ->assertSessionHasErrors(['deadline_at']);

        // DT-32: Past start (09:00 VN) and past deadline (12:00 VN) -> must reject overdue deadline
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-32 Past start past deadline',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'start_at' => '2026-12-30T09:00',
                'deadline_at' => '2026-12-30T12:00',
            ])
            ->assertSessionHasErrors(['deadline_at']);

        // DT-33: Deadline equal to start_at -> reject
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-33 Equal deadline',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'MEDIUM',
                'start_at' => '2026-12-31T09:00',
                'deadline_at' => '2026-12-31T09:00',
            ])
            ->assertSessionHasErrors(['deadline_at']);

        // DT-34: Deadline earlier than start_at -> reject
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-34 Deadline before start',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'MEDIUM',
                'start_at' => '2026-12-31T09:00',
                'deadline_at' => '2026-12-31T08:00',
            ])
            ->assertSessionHasErrors(['deadline_at']);

        // DT-38: Invalid date string returns validation error, never HTTP 500
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-38 Invalid date',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'LOW',
                'start_at' => 'not-a-valid-date',
                'deadline_at' => '2026-99-99T99:99',
            ])
            ->assertSessionHasErrors(['start_at', 'deadline_at']);

        // DT-35: Empty start_at + 16:00 VN (1h in future) -> accepted
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-35 Valid future deadline',
                'description' => 'Mô tả hợp lệ',
                'expected_result' => 'Kết quả hợp lệ',
                'priority' => 'HIGH',
                'start_at' => '',
                'deadline_at' => '2026-12-30T16:00',
            ])
            ->assertSessionHasNoErrors();

        $task = DepartmentTask::query()->where('title', 'DT-35 Valid future deadline')->firstOrFail();
        $this->assertSame('2026-12-30 08:00:00', $task->start_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-30 09:00:00', $task->deadline_at->format('Y-m-d H:i:s'));
    }

    public function test_dt_36_and_37_vietnam_to_utc_storage_and_display_roundtrip(): void
    {
        $this->freezeVietnamTime('2026-12-30 15:00:00');

        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-36 Roundtrip Timezone',
                'description' => 'Kiểm tra chuyển đổi múi giờ.',
                'expected_result' => 'Lưu UTC, hiển thị giờ Việt Nam.',
                'priority' => 'MEDIUM',
                'start_at' => '2026-12-31T09:00',
                'deadline_at' => '2026-12-31T17:00',
            ])
            ->assertSessionHasNoErrors();

        $task = DepartmentTask::query()->where('title', 'DT-36 Roundtrip Timezone')->firstOrFail();

        // DT-36: Stored in UTC without double conversion
        $this->assertSame('2026-12-31 02:00:00', $task->start_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-31 10:00:00', $task->deadline_at->format('Y-m-d H:i:s'));

        // DT-37: Rendered in Asia/Ho_Chi_Minh on index and show views
        $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.index'))
            ->assertOk()
            ->assertSee('31/12/2026 17:00');

        $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.show', $task))
            ->assertOk()
            ->assertSee('31/12/2026 09:00')
            ->assertSee('31/12/2026 17:00');
    }

    public function test_dt_39_to_46_department_assignment_eligibility_rules(): void
    {
        $this->freezeVietnamTime('2026-12-30 15:00:00');

        // DT-39: Department without manager
        $noManagerDept = Department::query()->create([
            'code' => 'PB-NO-MGR',
            'name' => 'Phòng Chưa Có Trưởng Phòng',
            'is_active' => true,
        ]);

        // DT-40: Manager employee belongs to a different department
        $wrongDeptMgrDept = Department::query()->create([
            'code' => 'PB-WRONG-EMP-DEPT',
            'name' => 'Phòng Sai Phòng Ban TP',
            'is_active' => true,
        ]);
        $otherUser = User::factory()->manager()->mustChangePassword(false)->create(['username' => 'mgr.wrongdept']);
        $wrongDeptEmp = Employee::query()->create([
            'user_id' => $otherUser->id,
            'department_id' => $this->eligibleDepartment->id,
            'position_id' => $this->posHead->id,
            'employee_code' => 'NV-31-40',
            'full_name' => 'TP Sai Phòng',
            'work_email' => 'tp40@company.local',
            'is_active' => true,
        ]);
        $wrongDeptMgrDept->forceFill(['manager_employee_id' => $wrongDeptEmp->id])->save();

        // DT-41: Manager employee inactive
        $inactiveEmpDept = Department::query()->create([
            'code' => 'PB-INACTIVE-EMP',
            'name' => 'Phòng TP Nghỉ Việc',
            'is_active' => true,
        ]);
        $inactiveEmpUser = User::factory()->manager()->mustChangePassword(false)->create(['username' => 'mgr.inactiveemp']);
        $inactiveEmp = Employee::query()->create([
            'user_id' => $inactiveEmpUser->id,
            'department_id' => $inactiveEmpDept->id,
            'position_id' => $this->posHead->id,
            'employee_code' => 'NV-31-41',
            'full_name' => 'TP Inactive',
            'work_email' => 'tp41@company.local',
            'is_active' => false,
        ]);
        $inactiveEmpDept->forceFill(['manager_employee_id' => $inactiveEmp->id])->save();

        // DT-42: Manager user inactive
        $inactiveUserDept = Department::query()->create([
            'code' => 'PB-INACTIVE-USER',
            'name' => 'Phòng User TP Bị Khóa',
            'is_active' => true,
        ]);
        $lockedMgrUser = User::factory()->manager()->inactive()->mustChangePassword(false)->create(['username' => 'mgr.locked']);
        $lockedMgrEmp = Employee::query()->create([
            'user_id' => $lockedMgrUser->id,
            'department_id' => $inactiveUserDept->id,
            'position_id' => $this->posHead->id,
            'employee_code' => 'NV-31-42',
            'full_name' => 'TP User Khóa',
            'work_email' => 'tp42@company.local',
            'is_active' => true,
        ]);
        $inactiveUserDept->forceFill(['manager_employee_id' => $lockedMgrEmp->id])->save();

        // DT-43: Manager user has invalid role (EMPLOYEE)
        $wrongRoleDept = Department::query()->create([
            'code' => 'PB-WRONG-ROLE',
            'name' => 'Phòng TP Sai Role',
            'is_active' => true,
        ]);
        $empRoleUser = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'mgr.wrongrole']);
        $empRoleEmp = Employee::query()->create([
            'user_id' => $empRoleUser->id,
            'department_id' => $wrongRoleDept->id,
            'position_id' => $this->posHead->id,
            'employee_code' => 'NV-31-43',
            'full_name' => 'TP Role Employee',
            'work_email' => 'tp43@company.local',
            'is_active' => true,
        ]);
        $wrongRoleDept->forceFill(['manager_employee_id' => $empRoleEmp->id])->save();

        // Dropdown on create page shows ONLY the eligible department
        $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.create'))
            ->assertOk()
            ->assertSee($this->eligibleDepartment->name)
            ->assertDontSee($noManagerDept->name)
            ->assertDontSee($wrongDeptMgrDept->name)
            ->assertDontSee($inactiveEmpDept->name)
            ->assertDontSee($inactiveUserDept->name)
            ->assertDontSee($wrongRoleDept->name);

        // Backend rejects every ineligible department on submit
        foreach ([$noManagerDept, $wrongDeptMgrDept, $inactiveEmpDept, $inactiveUserDept, $wrongRoleDept] as $ineligible) {
            $this->actingAsActiveUser($this->director)
                ->post(route('department-tasks.store'), [
                    'department_id' => $ineligible->id,
                    'title' => 'Should fail for '.$ineligible->code,
                    'description' => 'Mô tả',
                    'expected_result' => 'Kết quả',
                    'priority' => 'HIGH',
                    'deadline_at' => '2026-12-31T17:00',
                ])
                ->assertSessionHasErrors(['department_id']);
        }

        // DT-46: Eligible department succeeds
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-46 Eligible Success',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'deadline_at' => '2026-12-31T17:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('department_tasks', [
            'department_id' => $this->eligibleDepartment->id,
            'title' => 'DT-46 Eligible Success',
        ]);

        // DT-44: Department deactivated after form opened -> rejected by both route and service
        $this->eligibleDepartment->forceFill(['is_active' => false])->save();

        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->eligibleDepartment->id,
                'title' => 'DT-44 Deactivated after open',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'deadline_at' => '2026-12-31T17:00',
            ])
            ->assertSessionHasErrors(['department_id']);

        // DT-45: No eligible departments left -> create page displays Empty State and no submit button
        $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.create'))
            ->assertOk()
            ->assertSee('Chưa có phòng ban đủ điều kiện nhận nhiệm vụ')
            ->assertDontSee('name="department_id"', false);
    }

    public function test_dt_47_to_50_manager_acceptance_integrity_and_transaction_rollback(): void
    {
        $this->freezeVietnamTime('2026-12-30 15:00:00');

        $service = app(DepartmentTaskService::class);
        $task = $service->createTask([
            'department_id' => $this->eligibleDepartment->id,
            'title' => 'DT-47 Acceptance Integrity',
            'description' => 'Mô tả',
            'expected_result' => 'Kết quả',
            'priority' => 'HIGH',
            'deadline_at' => '2026-12-31T17:00',
        ], $this->director);

        // DT-50: If recording TaskHistory fails, entire transaction rolls back cleanly
        $shouldFailHistory = true;
        TaskHistory::creating(function () use (&$shouldFailHistory): void {
            if ($shouldFailHistory) {
                throw new RuntimeException('Simulated history failure');
            }
        });

        try {
            $service->acceptTask($task, $this->managerUser, 'Should rollback');
            $this->fail('Expected RuntimeException from simulated history failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated history failure', $exception->getMessage());
        } finally {
            $shouldFailHistory = false;
        }

        $task->refresh();
        $this->assertSame(DepartmentTaskStatus::PENDING_ACCEPTANCE, $task->status);
        $this->assertNull($task->accepted_by);
        $this->assertNull($task->accepted_at);
        $this->assertSame(0, TaskHistory::query()->where('department_task_id', $task->id)->where('action', 'ACCEPTED')->count());

        // DT-47: Replace manager before acceptance -> old manager rejected inside service transaction
        $newManagerUser = User::factory()->manager()->mustChangePassword(false)->create(['username' => 'manager.replacement']);
        $newManagerEmp = Employee::query()->create([
            'user_id' => $newManagerUser->id,
            'department_id' => $this->eligibleDepartment->id,
            'position_id' => $this->posHead->id,
            'employee_code' => 'NV-31-NEW',
            'full_name' => 'Trưởng phòng Mới',
            'work_email' => 'tp.new@company.local',
            'is_active' => true,
        ]);
        $this->eligibleDepartment->forceFill(['manager_employee_id' => $newManagerEmp->id])->save();

        try {
            $service->acceptTask($task, $this->managerUser, 'Old manager attempt');
            $this->fail('Expected AuthorizationException for replaced manager.');
        } catch (AuthorizationException) {
            // Expected
        }

        $this->assertSame(DepartmentTaskStatus::PENDING_ACCEPTANCE, $task->fresh()->status);

        // New manager accepts legitimately
        $accepted = $service->acceptTask($task, $newManagerUser, 'Tiếp nhận hợp lệ');
        $originalAcceptedBy = $accepted->accepted_by;
        $originalAcceptedAt = $accepted->accepted_at->toIso8601String();

        // DT-48 & DT-49: Duplicate acceptance does not create duplicate ACCEPTED history or overwrite accepted_by/accepted_at
        $this->freezeVietnamTime('2026-12-30 16:30:00');
        try {
            $service->acceptTask($accepted, $newManagerUser, 'Duplicate attempt');
            $this->fail('Expected ValidationException on duplicate acceptance.');
        } catch (ValidationException) {
            // Expected
        }

        $reloaded = $accepted->fresh();
        $this->assertSame($originalAcceptedBy, $reloaded->accepted_by);
        $this->assertSame($originalAcceptedAt, $reloaded->accepted_at->toIso8601String());
        $this->assertSame(1, TaskHistory::query()->where('department_task_id', $task->id)->where('action', 'ACCEPTED')->count());
    }
}
