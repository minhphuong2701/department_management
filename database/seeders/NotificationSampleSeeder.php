<?php

namespace Database\Seeders;

use App\Enums\DepartmentTaskStatus;
use App\Enums\NotificationTargetType;
use App\Enums\ReminderType;
use App\Enums\TaskStatus;
use App\Models\DepartmentTask;
use App\Models\MeetingParticipant;
use App\Models\Task;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class NotificationSampleSeeder extends Seeder
{
    /**
     * Khởi tạo thông báo cá nhân và nhắc hạn mẫu gắn với bản ghi nghiệp vụ thật cho môi trường local/testing.
     *
     * Không hardcode target_id, không tạo thông báo giả khi bản ghi đích chưa tồn tại,
     * chỉ gửi cho người nhận đang hoạt động đúng thẩm quyền/liên quan và đảm bảo idempotent qua nhiều giờ chạy.
     */
    public function run(NotificationService $notificationService): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->seedDepartmentTaskNotification($notificationService);
        $this->seedTaskDeadlineReminder($notificationService);
        $this->seedMeetingInvitationNotification($notificationService);
    }

    /**
     * Tạo thông báo mẫu cho Trưởng phòng của phòng ban đủ điều kiện đang có nhiệm vụ phòng ban thật.
     */
    private function seedDepartmentTaskNotification(NotificationService $notificationService): void
    {
        $departmentTask = DepartmentTask::query()
            ->whereIn('status', [
                DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
                DepartmentTaskStatus::IN_PROGRESS->value,
            ])
            ->whereHas('department', static fn (Builder $query) => $query->eligibleForTaskAssignment())
            ->with('department.manager.user')
            ->orderByRaw(
                'CASE WHEN status = ? THEN 0 ELSE 1 END',
                [DepartmentTaskStatus::PENDING_ACCEPTANCE->value]
            )
            ->orderBy('id')
            ->first();

        if (! ($departmentTask instanceof DepartmentTask)) {
            return;
        }

        $managerUser = $departmentTask->department?->manager?->user;

        if (! ($managerUser instanceof User) || ! $managerUser->is_active) {
            return;
        }

        $notificationService->notifyUser(
            recipient: $managerUser,
            eventKey: "sample:department-task-assigned:{$departmentTask->id}:{$managerUser->id}",
            title: 'Nhiệm vụ phòng ban mới được giao',
            summary: sprintf(
                'Nhiệm vụ "%s" được giao cho phòng %s.',
                $departmentTask->title,
                $departmentTask->department->name
            ),
            targetType: NotificationTargetType::DEPARTMENT_TASK,
            targetId: $departmentTask->id,
        );
    }

    /**
     * Tạo nhắc hạn DUE_SOON mẫu gắn với deadline_at thật của công việc cá nhân chưa hoàn thành/hủy,
     * chưa quá hạn và nằm trong cửa sổ nhắc hạn sắp đến hạn (trong vòng 24 giờ theo FR-55/BR-14).
     */
    private function seedTaskDeadlineReminder(NotificationService $notificationService): void
    {
        $nowUtc = Carbon::now('UTC');
        $dueSoonThresholdUtc = $nowUtc->copy()->addHours(24);

        $task = Task::query()
            ->whereNotIn('status', [
                TaskStatus::COMPLETED->value,
                TaskStatus::CANCELLED->value,
            ])
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '>', $nowUtc)
            ->where('deadline_at', '<=', $dueSoonThresholdUtc)
            ->whereHas('assignee', static fn (Builder $query) => $query->where('users.is_active', true))
            ->with('assignee')
            ->orderBy('deadline_at')
            ->orderBy('id')
            ->first();

        if (! ($task instanceof Task) || ! ($task->assignee instanceof User) || $task->deadline_at === null) {
            return;
        }

        $notificationService->recordReminder(
            targetType: NotificationTargetType::TASK,
            targetId: $task->id,
            recipient: $task->assignee,
            reminderType: ReminderType::DUE_SOON,
            deadlineAt: $task->deadline_at,
            title: 'Công việc sắp đến hạn',
            summary: sprintf(
                'Công việc "%s" sắp đến hạn hoàn thành.',
                $task->title
            ),
        );
    }

    /**
     * Tạo thông báo mời họp mẫu cho người tham gia đang hoạt động của một cuộc họp thật còn lịch (SCHEDULED),
     * chưa bị hủy và chưa kết thúc nếu hệ thống đã có dữ liệu cuộc họp.
     */
    private function seedMeetingInvitationNotification(NotificationService $notificationService): void
    {
        $nowUtc = Carbon::now('UTC');

        $participant = MeetingParticipant::query()
            ->where('is_active_invite', true)
            ->whereHas('meeting', static function (Builder $query) use ($nowUtc): void {
                $query
                    ->where('status', 'SCHEDULED')
                    ->whereNull('cancelled_at')
                    ->whereNull('completed_at')
                    ->where('end_at', '>', $nowUtc);
            })
            ->whereHas('user', static fn (Builder $query) => $query->where('users.is_active', true))
            ->with(['meeting', 'user'])
            ->orderBy('id')
            ->first();

        if (
            ! ($participant instanceof MeetingParticipant)
            || $participant->meeting === null
            || ! ($participant->user instanceof User)
            || ! $participant->user->is_active
        ) {
            return;
        }

        $notificationService->notifyUser(
            recipient: $participant->user,
            eventKey: "sample:meeting-invited:{$participant->meeting_id}:{$participant->user_id}",
            title: 'Lời mời tham gia cuộc họp',
            summary: sprintf(
                'Bạn được mời tham gia cuộc họp "%s".',
                $participant->meeting->title
            ),
            targetType: NotificationTargetType::MEETING,
            targetId: $participant->meeting_id,
        );
    }
}
