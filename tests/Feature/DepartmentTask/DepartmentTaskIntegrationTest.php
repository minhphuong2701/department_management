<?php

namespace Tests\Feature\DepartmentTask;

use App\Enums\DepartmentTaskStatus;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\Employee;
use App\Models\Position;
use App\Models\TaskHistory;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Task\DepartmentTaskService;
use Database\Seeders\DepartmentTaskSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class DepartmentTaskIntegrationTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    private User $director;

    private User $admin;

    private User $employeeUser;

    private User $techManagerUser;

    private User $salesManagerUser;

    private Department $techDepartment;

    private Department $salesDepartment;

    private DepartmentTask $techPendingTask;

    private DepartmentTask $salesPendingTask;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->director = User::factory()->director()->mustChangePassword(false)->create([
            'username' => 'director.dt',
        ]);
        $this->admin = User::factory()->admin()->mustChangePassword(false)->create([
            'username' => 'admin.dt',
        ]);
        $this->employeeUser = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'employee.dt',
        ]);
        $this->techManagerUser = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'manager.tech.dt',
        ]);
        $this->salesManagerUser = User::factory()->manager()->mustChangePassword(false)->create([
            'username' => 'manager.sales.dt',
        ]);

        $posHead = Position::query()->create([
            'code' => 'CV-TP-DT',
            'name' => 'Trưởng phòng DT',
            'is_active' => true,
        ]);

        $this->techDepartment = Department::query()->create([
            'code' => 'PB-KT-DT',
            'name' => 'Phòng Kỹ thuật DT',
            'is_active' => true,
        ]);
        $this->salesDepartment = Department::query()->create([
            'code' => 'PB-KD-DT',
            'name' => 'Phòng Kinh doanh DT',
            'is_active' => true,
        ]);

        $techManagerEmp = Employee::query()->create([
            'user_id' => $this->techManagerUser->id,
            'department_id' => $this->techDepartment->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV-DT-01',
            'full_name' => 'Trưởng phòng Kỹ thuật',
            'work_email' => 'tp.kt.dt@company.local',
            'is_active' => true,
        ]);
        $salesManagerEmp = Employee::query()->create([
            'user_id' => $this->salesManagerUser->id,
            'department_id' => $this->salesDepartment->id,
            'position_id' => $posHead->id,
            'employee_code' => 'NV-DT-02',
            'full_name' => 'Trưởng phòng Kinh doanh',
            'work_email' => 'tp.kd.dt@company.local',
            'is_active' => true,
        ]);

        $this->techDepartment->forceFill(['manager_employee_id' => $techManagerEmp->id])->save();
        $this->salesDepartment->forceFill(['manager_employee_id' => $salesManagerEmp->id])->save();

        $service = app(DepartmentTaskService::class);
        $this->techPendingTask = $service->createTask([
            'department_id' => $this->techDepartment->id,
            'title' => 'Nhiệm vụ Phòng Kỹ thuật',
            'description' => 'Triển khai nâng cấp hạ tầng.',
            'expected_result' => 'Hệ thống vận hành ổn định.',
            'priority' => 'HIGH',
            'start_at' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
            'deadline_at' => now('Asia/Ho_Chi_Minh')->addDays(7)->format('Y-m-d H:i:s'),
        ], $this->director);

        $this->salesPendingTask = $service->createTask([
            'department_id' => $this->salesDepartment->id,
            'title' => 'Nhiệm vụ Phòng Kinh doanh',
            'description' => 'Mở rộng khách hàng doanh nghiệp.',
            'expected_result' => 'Đạt 20 hợp đồng mới.',
            'priority' => 'MEDIUM',
            'start_at' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
            'deadline_at' => now('Asia/Ho_Chi_Minh')->addDays(10)->format('Y-m-d H:i:s'),
        ], $this->director);
    }

    public function test_dt_01_to_04_authentication_and_account_state_middleware_enforced(): void
    {
        // DT-01: Guest redirected to login
        $this->get(route('department-tasks.index'))->assertRedirect(route('login'));
        $this->get(route('department-tasks.create'))->assertRedirect(route('login'));
        $this->get(route('department-tasks.show', $this->techPendingTask))->assertRedirect(route('login'));
        $this->post(route('department-tasks.accept', $this->techPendingTask))->assertRedirect(route('login'));

        // DT-02: Inactive user rejected
        $inactiveDirector = User::factory()->director()->inactive()->mustChangePassword(false)->create();
        $this->actingAsActiveUser($inactiveDirector)
            ->get(route('department-tasks.index'))
            ->assertRedirect(route('login'));

        // DT-03: Must change password redirected to password.edit
        $forcedPasswordDirector = User::factory()->director()->mustChangePassword(true)->create();
        $this->actingAsActiveUser($forcedPasswordDirector)
            ->get(route('department-tasks.index'))
            ->assertRedirect(route('password.edit'));

        // DT-04: Invalid session_version rejected
        $this->actingAs($this->director)
            ->withSession([AuthenticationService::SESSION_VERSION_KEY => 999])
            ->get(route('department-tasks.index'))
            ->assertRedirect(route('login'));
    }

    public function test_dt_05_to_10_and_28_role_and_department_scope_authorization(): void
    {
        // DT-05: Director views all department tasks
        $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.index'))
            ->assertOk()
            ->assertSee($this->techPendingTask->title)
            ->assertSee($this->salesPendingTask->title);

        // DT-06 & DT-28: Manager sees only own department's tasks
        $this->actingAsActiveUser($this->techManagerUser)
            ->get(route('department-tasks.index'))
            ->assertOk()
            ->assertSee($this->techPendingTask->title)
            ->assertDontSee($this->salesPendingTask->title);

        // DT-07: Manager cannot view another department's task directly
        $this->actingAsActiveUser($this->techManagerUser)
            ->get(route('department-tasks.show', $this->salesPendingTask))
            ->assertForbidden();

        // DT-08: Employee cannot access department tasks module
        $this->actingAsActiveUser($this->employeeUser)
            ->get(route('department-tasks.index'))
            ->assertForbidden();
        $this->actingAsActiveUser($this->employeeUser)
            ->get(route('department-tasks.show', $this->techPendingTask))
            ->assertForbidden();

        // DT-09: Admin does NOT bypass business policy (BR-02)
        $this->actingAsActiveUser($this->admin)
            ->get(route('department-tasks.index'))
            ->assertForbidden();
        $this->actingAsActiveUser($this->admin)
            ->get(route('department-tasks.create'))
            ->assertForbidden();
        $this->actingAsActiveUser($this->admin)
            ->post(route('department-tasks.store'), [])
            ->assertForbidden();

        // DT-10: Manager cannot access create/store routes
        $this->actingAsActiveUser($this->techManagerUser)
            ->get(route('department-tasks.create'))
            ->assertForbidden();
        $this->actingAsActiveUser($this->techManagerUser)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->techDepartment->id,
                'title' => 'Unauthorized',
                'description' => 'Test',
                'expected_result' => 'Test',
                'priority' => 'HIGH',
                'deadline_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            ])
            ->assertForbidden();
    }

    public function test_dt_11_to_17_director_creates_task_with_validation_and_server_side_fields(): void
    {
        // DT-14: Validation rejects missing required fields
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [])
            ->assertSessionHasErrors([
                'department_id',
                'title',
                'description',
                'expected_result',
                'priority',
                'deadline_at',
            ]);

        // DT-11 & DT-15: Non-existent or inactive department rejected
        $inactiveDept = Department::query()->create([
            'code' => 'PB-INACTIVE',
            'name' => 'Phòng Ngừng Hoạt Động',
            'is_active' => false,
        ]);

        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $inactiveDept->id,
                'title' => 'Task phòng ngừng hoạt động',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'deadline_at' => now('Asia/Ho_Chi_Minh')->addDays(5)->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors(['department_id']);

        // DT-16: Deadline before start_at OR in the past when start_at is omitted
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->techDepartment->id,
                'title' => 'Task sai deadline',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'start_at' => now('Asia/Ho_Chi_Minh')->addDays(5)->format('Y-m-d H:i:s'),
                'deadline_at' => now('Asia/Ho_Chi_Minh')->addDays(2)->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors(['deadline_at']);

        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->techDepartment->id,
                'title' => 'Task deadline quá khứ',
                'description' => 'Mô tả',
                'expected_result' => 'Kết quả',
                'priority' => 'HIGH',
                'start_at' => '',
                'deadline_at' => now('Asia/Ho_Chi_Minh')->subDay()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors(['deadline_at']);

        // DT-12, DT-13, DT-17: Valid creation ignores client-forged created_by/status and starts at PENDING_ACCEPTANCE
        $response = $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.store'), [
                'department_id' => $this->techDepartment->id,
                'title' => 'Triển khai tiêu chuẩn bảo mật Q2',
                'description' => 'Rà soát toàn bộ phân quyền và nhật ký.',
                'expected_result' => 'Báo cáo đánh giá đạt 100%.',
                'priority' => 'URGENT',
                'start_at' => '',
                'deadline_at' => now('Asia/Ho_Chi_Minh')->addDays(14)->format('Y-m-d H:i:s'),
                'created_by' => $this->admin->id,
                'status' => DepartmentTaskStatus::COMPLETED->value,
                'accepted_by' => $this->techManagerUser->id,
            ]);

        $created = DepartmentTask::query()->where('title', 'Triển khai tiêu chuẩn bảo mật Q2')->firstOrFail();
        $response->assertRedirect(route('department-tasks.show', $created));

        $this->assertSame($this->director->id, $created->created_by);
        $this->assertSame(DepartmentTaskStatus::PENDING_ACCEPTANCE, $created->status);
        $this->assertNull($created->accepted_by);
        $this->assertDatabaseHas('task_histories', [
            'department_task_id' => $created->id,
            'action' => 'CREATED',
            'actor_user_id' => $this->director->id,
            'to_status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
        ]);
    }

    public function test_dt_18_to_22_mandatory_manager_acceptance_and_state_transition_guards(): void
    {
        // DT-19: Sales Manager cannot accept Tech Department task
        $this->actingAsActiveUser($this->salesManagerUser)
            ->post(route('department-tasks.accept', $this->techPendingTask), [
                'acceptance_note' => 'Trái phòng ban',
            ])
            ->assertForbidden();

        // DT-21: Director cannot accept task (Manager-only action) and Show view has no reject button
        $this->actingAsActiveUser($this->director)
            ->post(route('department-tasks.accept', $this->techPendingTask))
            ->assertForbidden();

        $this->actingAsActiveUser($this->techManagerUser)
            ->get(route('department-tasks.show', $this->techPendingTask))
            ->assertOk()
            ->assertSee('Xác nhận tiếp nhận')
            ->assertDontSee('Từ chối nhiệm vụ');

        // DT-18: Tech Manager accepts own department task
        $this->actingAsActiveUser($this->techManagerUser)
            ->post(route('department-tasks.accept', $this->techPendingTask), [
                'acceptance_note' => 'Cần bổ sung 1 máy chủ thử nghiệm.',
            ])
            ->assertRedirect(route('department-tasks.show', $this->techPendingTask));

        $this->techPendingTask->refresh();
        $this->assertSame(DepartmentTaskStatus::IN_PROGRESS, $this->techPendingTask->status);
        $this->assertSame($this->techManagerUser->id, $this->techPendingTask->accepted_by);
        $this->assertNotNull($this->techPendingTask->accepted_at);
        $this->assertSame('Cần bổ sung 1 máy chủ thử nghiệm.', $this->techPendingTask->issue_note);
        $this->assertDatabaseHas('task_histories', [
            'department_task_id' => $this->techPendingTask->id,
            'action' => 'ACCEPTED',
            'actor_user_id' => $this->techManagerUser->id,
            'from_status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
            'to_status' => DepartmentTaskStatus::IN_PROGRESS->value,
        ]);

        // DT-20: Re-accepting an already IN_PROGRESS task is rejected by Policy
        $this->actingAsActiveUser($this->techManagerUser)
            ->post(route('department-tasks.accept', $this->techPendingTask))
            ->assertForbidden();

        // DT-22: Service rejects invalid state transition directly
        $this->expectException(ValidationException::class);
        app(DepartmentTaskService::class)->acceptTask($this->techPendingTask, $this->techManagerUser);
    }

    public function test_dt_23_to_27_relationships_seeder_idempotency_and_foreign_key_enforcement(): void
    {
        // DT-23 & DT-24: Task links cleanly to Department and active Manager
        $this->techPendingTask->load('department.manager.user');
        $this->assertSame($this->techDepartment->id, $this->techPendingTask->department->id);
        $this->assertSame($this->techManagerUser->id, $this->techPendingTask->department->manager->user->id);

        // DT-25 & DT-26: DepartmentTaskSeeder runs cleanly on OrganizationSeeder data and is idempotent
        $this->seed(OrganizationSeeder::class);
        $beforeTaskCount = DepartmentTask::query()->count();
        $beforeHistoryCount = TaskHistory::query()->count();

        $this->seed(DepartmentTaskSeeder::class);
        $afterFirstTaskCount = DepartmentTask::query()->count();
        $afterFirstHistoryCount = TaskHistory::query()->count();

        $this->assertSame($beforeTaskCount + 2, $afterFirstTaskCount);
        $this->assertSame($beforeHistoryCount + 3, $afterFirstHistoryCount);

        $seededInProgress = DepartmentTask::query()
            ->where('title', 'Rà soát quy trình vận hành nội bộ')
            ->firstOrFail();
        $this->assertNotSame($this->director->id, $seededInProgress->accepted_by);

        $this->seed(DepartmentTaskSeeder::class);
        $this->assertSame($afterFirstTaskCount, DepartmentTask::query()->count());
        $this->assertSame($afterFirstHistoryCount, TaskHistory::query()->count());

        // DT-27: Foreign key department_tasks.department_id -> departments.id is enforced
        $this->expectException(QueryException::class);
        DepartmentTask::query()->create([
            'department_id' => 999999,
            'created_by' => $this->director->id,
            'title' => 'Invalid FK Task',
            'description' => 'Should fail FK',
            'expected_result' => 'Fail',
            'priority' => 'LOW',
            'start_at' => now('UTC'),
            'deadline_at' => now('UTC')->addDay(),
            'status' => DepartmentTaskStatus::PENDING_ACCEPTANCE,
        ]);
    }

    public function test_dt_29_and_30_sidebar_and_common_layout_render_without_bootstrap_cdn(): void
    {
        // DT-29 & DT-30: Index, Create, Show render with shared Workvia Tabler layout & zero Bootstrap CDN
        $indexResponse = $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.index'))
            ->assertOk()
            ->assertSee('workvia-sidebar')
            ->assertSee('Nhiệm vụ phòng ban')
            ->assertSee($this->techDepartment->name)
            ->assertDontSee('cdn.jsdelivr.net');

        $this->assertStringContainsString('aria-current="page"', $indexResponse->getContent());

        $this->actingAsActiveUser($this->director)
            ->get(route('department-tasks.create'))
            ->assertOk()
            ->assertSee('workvia-sidebar')
            ->assertSee('Giao nhiệm vụ phòng ban')
            ->assertDontSee('cdn.jsdelivr.net');

        $this->actingAsActiveUser($this->techManagerUser)
            ->get(route('department-tasks.show', $this->techPendingTask))
            ->assertOk()
            ->assertSee('workvia-sidebar')
            ->assertSee($this->techDepartment->name)
            ->assertSee('Xác nhận tiếp nhận')
            ->assertDontSee('cdn.jsdelivr.net');
    }
}
