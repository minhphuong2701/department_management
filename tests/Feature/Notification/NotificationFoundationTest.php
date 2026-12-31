<?php

namespace Tests\Feature\Notification;

use App\Enums\NotificationTargetType;
use App\Enums\ReminderType;
use App\Models\DeadlineReminder;
use App\Models\Notification;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Notification\NotificationService;
use Database\Seeders\DepartmentTaskSeeder;
use Database\Seeders\NotificationSampleSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TaskSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class NotificationFoundationTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    public function test_notifications_and_deadline_reminders_tables_match_erd04(): void
    {
        $this->assertTrue(Schema::hasColumns('notifications', [
            'id',
            'event_key',
            'user_id',
            'title',
            'summary',
            'target_type',
            'target_id',
            'read_at',
            'created_at',
        ]));

        $this->assertTrue(Schema::hasColumns('deadline_reminders', [
            'id',
            'target_type',
            'target_id',
            'recipient_id',
            'reminder_type',
            'deadline_at',
            'event_key',
            'created_at',
        ]));
    }

    public function test_notifications_enforces_unique_event_key_per_user(): void
    {
        $user = User::factory()->employee()->create();

        Notification::query()->create([
            'event_key' => 'task.assigned:1:1',
            'user_id' => $user->id,
            'title' => 'Công việc mới',
            'summary' => 'Bạn được giao công việc mới.',
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 1,
        ]);

        $this->expectException(QueryException::class);

        Notification::query()->create([
            'event_key' => 'task.assigned:1:1',
            'user_id' => $user->id,
            'title' => 'Công việc mới (trùng)',
            'summary' => 'Không được phép trùng.',
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 1,
        ]);
    }

    public function test_deadline_reminders_enforces_five_column_unique_key(): void
    {
        $user = User::factory()->manager()->create();
        $deadline = Carbon::parse('2026-12-30 10:00:00', 'UTC');

        DeadlineReminder::query()->create([
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 5,
            'recipient_id' => $user->id,
            'reminder_type' => ReminderType::DUE_SOON->value,
            'deadline_at' => $deadline,
            'event_key' => 'reminder:TASK:5:'.$user->id.':DUE_SOON:20261230100000',
        ]);

        $this->expectException(QueryException::class);

        DeadlineReminder::query()->create([
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 5,
            'recipient_id' => $user->id,
            'reminder_type' => ReminderType::DUE_SOON->value,
            'deadline_at' => $deadline,
            'event_key' => 'reminder:TASK:5:'.$user->id.':DUE_SOON:20261230100000',
        ]);
    }

    public function test_user_referenced_by_notification_cannot_be_physically_deleted(): void
    {
        $user = User::factory()->employee()->create();

        Notification::query()->create([
            'event_key' => 'meeting.created:1',
            'user_id' => $user->id,
            'title' => 'Mời họp',
            'summary' => 'Bạn có lời mời họp mới.',
            'target_type' => NotificationTargetType::MEETING->value,
            'target_id' => 1,
        ]);

        $this->expectException(QueryException::class);

        $user->delete();
    }

    public function test_notification_service_deduplicates_recipients_and_ignores_inactive_users(): void
    {
        $activeUser = User::factory()->employee()->create();
        $inactiveUser = User::factory()->employee()->inactive()->create();
        $service = app(NotificationService::class);

        $created = $service->notifyUsers(
            recipients: [$activeUser, $activeUser->id, $inactiveUser],
            eventKey: 'task.submitted:10:v1',
            title: 'Có kết quả chờ nghiệm thu',
            summary: 'Nhân viên vừa nộp kết quả phiên bản 1.',
            targetType: NotificationTargetType::TASK,
            targetId: 10,
        );

        $this->assertSame(1, $created);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'event_key' => 'task.submitted:10:v1',
            'user_id' => $activeUser->id,
        ]);

        // Re-sending the same event_key must not create duplicates.
        $retried = $service->notifyUsers(
            recipients: [$activeUser],
            eventKey: 'task.submitted:10:v1',
            title: 'Có kết quả chờ nghiệm thu',
            summary: 'Nhân viên vừa nộp kết quả phiên bản 1.',
            targetType: NotificationTargetType::TASK,
            targetId: 10,
        );

        $this->assertSame(0, $retried);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_notification_rolls_back_when_surrounding_transaction_fails(): void
    {
        $user = User::factory()->director()->create();
        $service = app(NotificationService::class);

        try {
            DB::transaction(function () use ($service, $user): void {
                $service->notifyUser(
                    recipient: $user,
                    eventKey: 'report.submitted:99:v1',
                    title: 'Báo cáo nhiệm vụ mới',
                    summary: 'Không được tồn tại sau rollback.',
                    targetType: NotificationTargetType::DEPARTMENT_TASK,
                    targetId: 99,
                );

                throw new RuntimeException('Simulated workflow failure');
            });
        } catch (RuntimeException) {
            // Expected rollback trigger.
        }

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_record_reminder_creates_both_records_once_per_deadline(): void
    {
        $user = User::factory()->employee()->create();
        $service = app(NotificationService::class);
        $deadline = Carbon::parse('2026-12-31 08:00:00', 'UTC');

        $first = $service->recordReminder(
            targetType: NotificationTargetType::TASK,
            targetId: 42,
            recipient: $user,
            reminderType: ReminderType::DUE_SOON,
            deadlineAt: $deadline,
            title: 'Công việc sắp đến hạn',
            summary: 'Còn dưới 24 giờ.',
        );

        $second = $service->recordReminder(
            targetType: NotificationTargetType::TASK,
            targetId: 42,
            recipient: $user,
            reminderType: ReminderType::DUE_SOON,
            deadlineAt: $deadline,
            title: 'Công việc sắp đến hạn',
            summary: 'Còn dưới 24 giờ.',
        );

        $this->assertTrue($first);
        $this->assertFalse($second);
        $this->assertDatabaseCount('deadline_reminders', 1);
        $this->assertDatabaseCount('notifications', 1);

        // Changing the deadline allows a new reminder for the new deadline_at.
        $rescheduled = $service->recordReminder(
            targetType: NotificationTargetType::TASK,
            targetId: 42,
            recipient: $user,
            reminderType: ReminderType::DUE_SOON,
            deadlineAt: $deadline->copy()->addDay(),
            title: 'Công việc sắp đến hạn (hạn mới)',
            summary: 'Hạn mới còn dưới 24 giờ.',
        );

        $this->assertTrue($rescheduled);
        $this->assertDatabaseCount('deadline_reminders', 2);
        $this->assertDatabaseCount('notifications', 2);
    }

    /**
     * Đảm bảo recordReminder không trả về true và không để lại bản ghi nhắc hạn mồ côi
     * khi thông báo cá nhân tương ứng không thể tạo mới (ví dụ đã tồn tại cùng event_key).
     */
    public function test_record_reminder_returns_false_and_leaves_no_orphan_when_notification_not_created(): void
    {
        $user = User::factory()->employee()->create();
        $service = app(NotificationService::class);
        $deadline = Carbon::parse('2026-12-31 12:00:00', 'UTC');

        $eventKey = $service->buildReminderEventKey(
            NotificationTargetType::TASK->value,
            77,
            $user->id,
            ReminderType::DUE_SOON->value,
            $deadline
        );

        Notification::query()->create([
            'event_key' => $eventKey,
            'user_id' => $user->id,
            'title' => 'Thông báo đã tồn tại trước đó',
            'summary' => 'Trùng event_key với nhắc hạn sắp ghi.',
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 77,
        ]);

        $recorded = $service->recordReminder(
            targetType: NotificationTargetType::TASK,
            targetId: 77,
            recipient: $user,
            reminderType: ReminderType::DUE_SOON,
            deadlineAt: $deadline,
            title: 'Công việc sắp đến hạn',
            summary: 'Không được ghi nhận thành công khi thông báo không được tạo mới.',
        );

        $this->assertFalse($recorded);
        $this->assertDatabaseCount('deadline_reminders', 0);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_sample_seeder_is_idempotent(): void
    {
        User::factory()->director()->create();

        $this->seed([
            RoleSeeder::class,
            OrganizationSeeder::class,
            DepartmentTaskSeeder::class,
            TaskSeeder::class,
            NotificationSampleSeeder::class,
        ]);

        $firstCount = Notification::query()->count();
        $firstReminderCount = DeadlineReminder::query()->count();

        $this->seed(NotificationSampleSeeder::class);

        $this->assertGreaterThan(0, $firstCount);
        $this->assertSame($firstCount, Notification::query()->count());
        $this->assertSame($firstReminderCount, DeadlineReminder::query()->count());
    }

    public function test_notifications_page_displays_only_authenticated_users_notifications(): void
    {
        $owner = User::factory()->employee()->mustChangePassword(false)->create();
        $other = User::factory()->employee()->mustChangePassword(false)->create();

        Notification::query()->create([
            'event_key' => 'owner.event:1',
            'user_id' => $owner->id,
            'title' => 'Thông báo của bạn',
            'summary' => 'Chỉ chủ sở hữu được xem.',
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 1,
        ]);

        Notification::query()->create([
            'event_key' => 'other.event:1',
            'user_id' => $other->id,
            'title' => 'Thông báo người khác',
            'summary' => 'Không được phép lộ.',
            'target_type' => NotificationTargetType::TASK->value,
            'target_id' => 2,
        ]);

        $response = $this->actingAsActiveUser($owner)->get(route('notifications.index'));

        $response->assertOk();
        $response->assertSee('Thông báo của bạn');
        $response->assertSee('Theo dõi thông báo công việc, nhiệm vụ phòng ban, lịch họp và nhắc hạn.');
        $response->assertDontSee('Thông báo người khác');
        $response->assertSee(route('notifications.index'));
    }

    public function test_notifications_route_enforces_auth_and_account_active_middleware(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $inactive = User::factory()->employee()->inactive()->mustChangePassword(false)->create();
        $this->actingAsActiveUser($inactive)
            ->get(route('notifications.index'))
            ->assertRedirect(route('login'));

        $forcedPassword = User::factory()->employee()->mustChangePassword(true)->create();
        $this->actingAsActiveUser($forcedPassword)
            ->get(route('notifications.index'))
            ->assertRedirect(route('password.edit'));

        $active = User::factory()->employee()->mustChangePassword(false)->create();
        $this->actingAs($active)
            ->withSession([AuthenticationService::SESSION_VERSION_KEY => 999])
            ->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_notification_sample_seeder_skips_in_production(): void
    {
        User::factory()->director()->create();

        $this->app->detectEnvironment(static fn (): string => 'production');
        (new NotificationSampleSeeder)->run(app(NotificationService::class));

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('deadline_reminders', 0);
    }
}
