<?php

namespace Tests\Feature\Notification;

use App\Enums\DepartmentTaskStatus;
use App\Enums\NotificationTargetType;
use App\Enums\TaskStatus;
use App\Models\DeadlineReminder;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\Employee;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Notification;
use App\Models\Position;
use App\Models\Task;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DepartmentTaskSeeder;
use Database\Seeders\NotificationSampleSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TaskSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class NotificationSampleSeederTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    /**
     * Đảm bảo khôi phục thời gian hệ thống sau các bài kiểm thử có dùng Carbon::setTestNow().
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * SEED-01: Chạy lần đầu khi có đầy đủ dữ liệu thật (DepartmentTask, Task, Meeting)
     * phải sinh thông báo và nhắc hạn gắn đúng target_id thật và đúng người nhận hợp lệ.
     */
    public function test_seed_01_creates_notifications_for_real_targets_and_eligible_recipients(): void
    {
        $fixture = $this->createFullRealDataFixture();

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseCount('deadline_reminders', 1);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $fixture['manager']->id,
            'target_type' => NotificationTargetType::DEPARTMENT_TASK->value,
            'target_id' => $fixture['departmentTask']->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $fixture['employee']->id,
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => $fixture['task']->id,
        ]);

        $this->assertDatabaseHas('deadline_reminders', [
            'recipient_id' => $fixture['employee']->id,
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => $fixture['task']->id,
            'deadline_at' => $fixture['task']->deadline_at->utc()->format('Y-m-d H:i:s'),
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $fixture['participant']->id,
            'target_type' => NotificationTargetType::MEETING->value,
            'target_id' => $fixture['meeting']->id,
        ]);
    }

    /**
     * SEED-02: Chạy lại seeder lần thứ hai tại cùng thời điểm không tạo bản ghi trùng lặp.
     */
    public function test_seed_02_rerunning_at_same_time_creates_no_duplicates(): void
    {
        $this->createFullRealDataFixture();

        $this->seed(NotificationSampleSeeder::class);
        $notificationCount = Notification::query()->count();
        $reminderCount = DeadlineReminder::query()->count();

        $this->seed(NotificationSampleSeeder::class);

        $this->assertSame(3, $notificationCount);
        $this->assertSame(1, $reminderCount);
        $this->assertDatabaseCount('notifications', $notificationCount);
        $this->assertDatabaseCount('deadline_reminders', $reminderCount);
    }

    /**
     * SEED-03: Chạy lại seeder ở giờ khác (dịch thời gian +3 giờ) không sinh nhắc hạn hay thông báo trùng.
     */
    public function test_seed_03_rerunning_hours_later_creates_no_duplicate_reminders(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 08:00:00', 'UTC'));
        $this->createFullRealDataFixture();

        $this->seed(NotificationSampleSeeder::class);
        $initialNotifications = Notification::query()->count();
        $initialReminders = DeadlineReminder::query()->count();

        Carbon::setTestNow(Carbon::parse('2026-12-31 11:00:00', 'UTC'));
        $this->seed(NotificationSampleSeeder::class);

        $this->assertSame(3, $initialNotifications);
        $this->assertSame(1, $initialReminders);
        $this->assertDatabaseCount('notifications', $initialNotifications);
        $this->assertDatabaseCount('deadline_reminders', $initialReminders);
    }

    /**
     * SEED-04: Khi chưa có công việc cá nhân (Task), seeder bỏ qua nhắc hạn công việc một cách an toàn.
     */
    public function test_seed_04_skips_task_reminder_when_no_task_exists(): void
    {
        User::factory()->director()->create();

        $this->seed([
            RoleSeeder::class,
            OrganizationSeeder::class,
            DepartmentTaskSeeder::class,
            NotificationSampleSeeder::class,
        ]);

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('deadline_reminders', 0);
        $this->assertDatabaseMissing('notifications', [
            'target_type' => NotificationTargetType::TASK->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'target_type' => NotificationTargetType::DEPARTMENT_TASK->value,
        ]);
    }

    /**
     * SEED-05: Khi chưa có cuộc họp (Meeting), seeder không tạo thông báo mời họp giả.
     */
    public function test_seed_05_skips_meeting_notification_when_no_meeting_exists(): void
    {
        User::factory()->director()->create();

        $this->seed([
            RoleSeeder::class,
            OrganizationSeeder::class,
            DepartmentTaskSeeder::class,
            TaskSeeder::class,
            NotificationSampleSeeder::class,
        ]);

        $this->assertDatabaseCount('meetings', 0);
        $this->assertDatabaseMissing('notifications', [
            'target_type' => NotificationTargetType::MEETING->value,
        ]);
    }

    /**
     * SEED-06: Người dùng bị vô hiệu hóa (is_active = false) không nhận bất kỳ thông báo hay nhắc hạn nào.
     */
    public function test_seed_06_inactive_users_receive_no_notifications_or_reminders(): void
    {
        $fixture = $this->createFullRealDataFixture();

        $fixture['manager']->is_active = false;
        $fixture['manager']->save();

        $fixture['employee']->is_active = false;
        $fixture['employee']->save();

        $fixture['participant']->is_active = false;
        $fixture['participant']->save();

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('deadline_reminders', 0);
    }

    /**
     * SEED-07: Người dùng không liên quan (Admin, Director, nhân viên khác) không nhận thông báo của mục tiêu khác.
     */
    public function test_seed_07_unrelated_users_do_not_receive_others_notifications(): void
    {
        $fixture = $this->createFullRealDataFixture();
        $admin = User::factory()->admin()->mustChangePassword(false)->create();
        $unrelatedEmployee = User::factory()->employee()->mustChangePassword(false)->create();

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseMissing('notifications', ['user_id' => $admin->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $fixture['director']->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $unrelatedEmployee->id]);
        $this->assertDatabaseMissing('deadline_reminders', ['recipient_id' => $admin->id]);
        $this->assertDatabaseMissing('deadline_reminders', ['recipient_id' => $unrelatedEmployee->id]);
    }

    /**
     * SEED-08: Trên môi trường production, seeder tuyệt đối không chèn dữ liệu mẫu kể cả khi có bản ghi thật.
     */
    public function test_seed_08_production_environment_skips_seeding_even_with_real_data(): void
    {
        $this->createFullRealDataFixture();

        $this->app->detectEnvironment(static fn (): string => 'production');
        (new NotificationSampleSeeder)->run(app(NotificationService::class));

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('deadline_reminders', 0);
    }

    /**
     * SEED-09: Hoạt động chính xác khi ID bản ghi đích khác 1 (không phụ thuộc targetId = 1).
     */
    public function test_seed_09_uses_actual_target_ids_even_when_ids_are_not_one(): void
    {
        $fixture = $this->createFullRealDataFixture(withOffsetRecords: true);

        $this->assertNotSame(1, $fixture['departmentTask']->id);
        $this->assertNotSame(1, $fixture['task']->id);
        $this->assertNotSame(1, $fixture['meeting']->id);

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $fixture['manager']->id,
            'target_type' => NotificationTargetType::DEPARTMENT_TASK->value,
            'target_id' => $fixture['departmentTask']->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $fixture['employee']->id,
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => $fixture['task']->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $fixture['participant']->id,
            'target_type' => NotificationTargetType::MEETING->value,
            'target_id' => $fixture['meeting']->id,
        ]);
    }

    /**
     * SEED-10: Không ghi đè hoặc xóa thông báo nghiệp vụ đã tồn tại trước đó khi chạy seeder.
     */
    public function test_seed_10_preserves_existing_real_notifications(): void
    {
        $fixture = $this->createFullRealDataFixture();
        $existing = Notification::query()->create([
            'event_key' => 'business:real-event:999',
            'user_id' => $fixture['director']->id,
            'title' => 'Thông báo nghiệp vụ hiện có',
            'summary' => 'Bản ghi thật phải được giữ nguyên.',
            'target_type' => NotificationTargetType::DEPARTMENT_TASK->value,
            'target_id' => $fixture['departmentTask']->id,
        ]);

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseHas('notifications', [
            'id' => $existing->id,
            'event_key' => 'business:real-event:999',
            'title' => 'Thông báo nghiệp vụ hiện có',
        ]);
        $this->assertDatabaseCount('notifications', 4);
    }

    /**
     * Kiểm tra chạy DatabaseSeeder toàn bộ 2 lần liên tiếp (kể cả khi dịch thời gian) vẫn idempotent hoàn toàn.
     * Lưu ý: TaskSeeder tạo công việc có hạn +10 ngày (> 24h) nên không sinh nhắc hạn DUE_SOON sai ngữ nghĩa.
     */
    public function test_full_database_seeder_is_idempotent_across_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 09:00:00', 'UTC'));
        User::factory()->director()->create();
        $this->seed(DatabaseSeeder::class);

        $notificationCount = Notification::query()->count();
        $reminderCount = DeadlineReminder::query()->count();

        Carbon::setTestNow(Carbon::parse('2026-12-31 14:00:00', 'UTC'));
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, $notificationCount);
        $this->assertSame(0, $reminderCount);
        $this->assertDatabaseCount('notifications', $notificationCount);
        $this->assertDatabaseCount('deadline_reminders', $reminderCount);

        // Xác nhận mọi thông báo được tạo đều trỏ đến target_id có thật và không có thông báo Meeting giả.
        $this->assertDatabaseMissing('notifications', [
            'target_type' => NotificationTargetType::MEETING->value,
        ]);
    }

    /**
     * SEED-11: Nhắc hạn DUE_SOON không được chọn công việc đã quá hạn (<= now) hoặc còn quá xa (> 24 giờ).
     */
    public function test_seed_11_due_soon_skips_overdue_and_far_future_tasks(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 08:00:00', 'UTC'));
        $fixture = $this->createFullRealDataFixture();

        // Cập nhật công việc mẫu hiện có sang đã quá hạn và thêm một công việc hạn còn 5 ngày (> 24 giờ).
        $fixture['task']->update([
            'deadline_at' => Carbon::now('UTC')->subHours(2),
        ]);

        Task::query()->create([
            'department_task_id' => $fixture['departmentTask']->id,
            'assigned_to' => $fixture['employee']->id,
            'assigned_by' => $fixture['manager']->id,
            'title' => 'Công việc hạn còn xa',
            'description' => 'Còn 5 ngày mới đến hạn nên không thuộc cửa sổ DUE_SOON 24 giờ.',
            'priority' => 'MEDIUM',
            'start_at' => Carbon::now('UTC')->subDay(),
            'deadline_at' => Carbon::now('UTC')->addDays(5),
            'status' => TaskStatus::IN_PROGRESS,
        ]);

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseCount('deadline_reminders', 0);
        $this->assertDatabaseMissing('notifications', [
            'target_type' => NotificationTargetType::TASK->value,
        ]);
    }

    /**
     * SEED-12: Thông báo mời họp không được chọn cuộc họp đã hoàn thành, đã hủy hoặc đã quá giờ kết thúc.
     */
    public function test_seed_12_meeting_notification_skips_completed_cancelled_and_ended_meetings(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 08:00:00', 'UTC'));
        $fixture = $this->createFullRealDataFixture();

        // Chuyển cuộc họp mẫu hiện có sang trạng thái đã hoàn thành.
        $fixture['meeting']->update([
            'status' => 'COMPLETED',
            'completed_at' => Carbon::now('UTC')->subHour(),
        ]);

        // Thêm cuộc họp đã quá giờ kết thúc dù status vẫn SCHEDULED.
        $endedMeeting = Meeting::query()->create([
            'organizer_id' => $fixture['director']->id,
            'title' => 'Cuộc họp đã kết thúc theo thời gian',
            'description' => 'Thời gian kết thúc đã nằm trong quá khứ.',
            'start_at' => Carbon::now('UTC')->subHours(3),
            'end_at' => Carbon::now('UTC')->subHour(),
            'location_or_link' => 'Phòng họp C',
            'status' => 'SCHEDULED',
            'version_no' => 1,
        ]);

        MeetingParticipant::query()->create([
            'meeting_id' => $endedMeeting->id,
            'user_id' => $fixture['participant']->id,
            'response_status' => 'PENDING',
            'is_active_invite' => true,
        ]);

        $this->seed(NotificationSampleSeeder::class);

        $this->assertDatabaseMissing('notifications', [
            'target_type' => NotificationTargetType::MEETING->value,
        ]);
    }

    /**
     * Kiểm tra luồng HTTP UI sau khi seed toàn hệ thống: Trưởng phòng mở được liên kết nhiệm vụ phòng ban (200),
     * Nhân viên thấy trạng thái thông báo sạch (không có thông báo giả) và bị chặn /department-tasks (403), Admin/Director thấy trạng thái rỗng sạch.
     */
    public function test_seeded_notifications_render_valid_links_and_respect_role_boundaries(): void
    {
        $director = User::factory()->director()->mustChangePassword(false)->create();
        $admin = User::factory()->admin()->mustChangePassword(false)->create();

        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('username', 'tp.kythuat')->firstOrFail();
        $manager->must_change_password = false;
        $manager->save();

        $employee = User::query()->where('username', 'nv.kythuat1')->firstOrFail();
        $employee->must_change_password = false;
        $employee->save();

        $deptNotification = Notification::query()
            ->where('user_id', $manager->id)
            ->where('target_type', NotificationTargetType::DEPARTMENT_TASK->value)
            ->firstOrFail();

        $targetUrl = $deptNotification->targetUrl();
        $this->assertNotNull($targetUrl);

        $this->actingAsActiveUser($manager)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($deptNotification->title)
            ->assertSee($targetUrl);

        $this->actingAsActiveUser($manager)
            ->get($targetUrl)
            ->assertOk();

        $this->actingAsActiveUser($employee)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Chưa có thông báo nào')
            ->assertDontSee('Lời mời tham gia cuộc họp');

        $this->actingAsActiveUser($employee)
            ->get(route('department-tasks.index'))
            ->assertForbidden();

        $this->actingAsActiveUser($director)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Chưa có thông báo nào');

        $this->actingAsActiveUser($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Chưa có thông báo nào');
    }

    /**
     * Tạo bộ dữ liệu thật tối thiểu cho phòng ban, nhiệm vụ phòng ban, công việc cá nhân và cuộc họp.
     *
     * @return array{
     *     director: User,
     *     manager: User,
     *     employee: User,
     *     participant: User,
     *     departmentTask: DepartmentTask,
     *     task: Task,
     *     meeting: Meeting
     * }
     */
    private function createFullRealDataFixture(bool $withOffsetRecords = false): array
    {
        $director = User::factory()->director()->mustChangePassword(false)->create();
        $manager = User::factory()->manager()->mustChangePassword(false)->create();
        $employee = User::factory()->employee()->mustChangePassword(false)->create();
        $participant = User::factory()->employee()->mustChangePassword(false)->create();

        $department = Department::query()->create([
            'code' => 'DEPT-SEED',
            'name' => 'Phòng Kiểm thử Tích hợp',
            'is_active' => true,
        ]);

        $managerPosition = Position::query()->create([
            'code' => 'POS-TP-SEED',
            'name' => 'Trưởng phòng',
            'is_active' => true,
        ]);

        $staffPosition = Position::query()->create([
            'code' => 'POS-NV-SEED',
            'name' => 'Chuyên viên',
            'is_active' => true,
        ]);

        $managerEmployee = Employee::query()->create([
            'user_id' => $manager->id,
            'employee_code' => 'EMP-MGR-01',
            'full_name' => 'Trưởng phòng Mẫu',
            'department_id' => $department->id,
            'position_id' => $managerPosition->id,
            'is_active' => true,
        ]);

        $department->update(['manager_employee_id' => $managerEmployee->id]);

        Employee::query()->create([
            'user_id' => $employee->id,
            'employee_code' => 'EMP-STF-01',
            'full_name' => 'Nhân viên Mẫu',
            'department_id' => $department->id,
            'position_id' => $staffPosition->id,
            'is_active' => true,
        ]);

        $now = Carbon::now('UTC');

        if ($withOffsetRecords) {
            // Tạo các bản ghi đã hoàn thành/hủy trước để bản ghi đủ điều kiện có ID > 1.
            $completedDeptTask = DepartmentTask::query()->create([
                'department_id' => $department->id,
                'created_by' => $director->id,
                'title' => 'Nhiệm vụ cũ đã hoàn thành',
                'description' => 'Mô tả nhiệm vụ cũ',
                'expected_result' => 'Kết quả kỳ vọng nhiệm vụ cũ',
                'priority' => 'LOW',
                'start_at' => $now->copy()->subDays(10),
                'deadline_at' => $now->copy()->subDays(2),
                'status' => DepartmentTaskStatus::COMPLETED,
                'accepted_by' => $manager->id,
                'accepted_at' => $now->copy()->subDays(9),
                'completed_at' => $now->copy()->subDays(2),
            ]);

            Task::query()->create([
                'department_task_id' => $completedDeptTask->id,
                'assigned_to' => $employee->id,
                'assigned_by' => $manager->id,
                'title' => 'Công việc cũ đã hủy',
                'description' => 'Không được chọn làm nhắc hạn',
                'priority' => 'LOW',
                'start_at' => $now->copy()->subDays(9),
                'deadline_at' => $now->copy()->subDays(3),
                'status' => TaskStatus::CANCELLED,
            ]);

            Meeting::query()->create([
                'organizer_id' => $director->id,
                'title' => 'Cuộc họp cũ đã hủy',
                'description' => 'Cuộc họp đã hủy trước đó.',
                'start_at' => $now->copy()->addDays(1),
                'end_at' => $now->copy()->addDays(1)->addHour(),
                'location_or_link' => 'Phòng họp A',
                'status' => 'CANCELLED',
                'version_no' => 1,
                'cancelled_at' => $now,
            ]);
        }

        $departmentTask = DepartmentTask::query()->create([
            'department_id' => $department->id,
            'created_by' => $director->id,
            'title' => 'Triển khai kế hoạch tích hợp quý I',
            'description' => 'Mô tả nhiệm vụ phòng ban thật.',
            'expected_result' => 'Hoàn tất biên bản tích hợp toàn hệ thống.',
            'priority' => 'HIGH',
            'start_at' => $now->copy()->subDay(),
            'deadline_at' => $now->copy()->addDays(7),
            'status' => DepartmentTaskStatus::PENDING_ACCEPTANCE,
        ]);

        $task = Task::query()->create([
            'department_task_id' => $departmentTask->id,
            'assigned_to' => $employee->id,
            'assigned_by' => $manager->id,
            'title' => 'Hoàn thiện báo cáo kỹ thuật',
            'description' => 'Công việc cá nhân thật đang thực hiện và sắp đến hạn trong 24 giờ.',
            'priority' => 'MEDIUM',
            'start_at' => $now->copy()->subDay(),
            'deadline_at' => $now->copy()->addHours(12),
            'status' => TaskStatus::IN_PROGRESS,
        ]);

        $meeting = Meeting::query()->create([
            'organizer_id' => $director->id,
            'title' => 'Họp rà soát tiến độ tuần',
            'description' => 'Cuộc họp nội bộ định kỳ.',
            'start_at' => $now->copy()->addDays(2),
            'end_at' => $now->copy()->addDays(2)->addHour(),
            'location_or_link' => 'Phòng họp B',
            'status' => 'SCHEDULED',
            'version_no' => 1,
        ]);

        MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'user_id' => $participant->id,
            'response_status' => 'PENDING',
            'is_active_invite' => true,
        ]);

        return [
            'director' => $director,
            'manager' => $manager,
            'employee' => $employee,
            'participant' => $participant,
            'departmentTask' => $departmentTask,
            'task' => $task,
            'meeting' => $meeting,
        ];
    }
}
