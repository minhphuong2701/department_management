<?php

namespace Database\Seeders;

use App\Enums\NotificationTargetType;
use App\Enums\ReminderType;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class NotificationSampleSeeder extends Seeder
{
    /**
     * Khởi tạo thông báo cá nhân và nhắc hạn mẫu cho môi trường local/testing.
     * Đảm bảo idempotent nhờ khóa duy nhất event_key + user_id và không chạy trên production.
     */
    public function run(NotificationService $notificationService): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $users = User::query()->where('is_active', true)->orderBy('id')->get();

        if ($users->isEmpty()) {
            return;
        }

        foreach ($users as $user) {
            $notificationService->notifyUser(
                recipient: $user,
                eventKey: "sample:department-task-assigned:{$user->id}:1",
                title: 'Nhiệm vụ phòng ban mới được giao',
                summary: 'Bạn có một thông báo mẫu: Nhiệm vụ "Nâng cấp hệ thống nội bộ" đang chờ tiếp nhận và triển khai.',
                targetType: NotificationTargetType::DEPARTMENT_TASK,
                targetId: 1,
            );

            $notificationService->notifyUser(
                recipient: $user,
                eventKey: "sample:meeting-invited:{$user->id}:1",
                title: 'Lời mời họp giao ban tuần',
                summary: 'Bạn được mời tham gia buổi họp giao ban tuần lúc 09:00 thứ Hai.',
                targetType: NotificationTargetType::MEETING,
                targetId: 1,
            );

            $notificationService->recordReminder(
                targetType: NotificationTargetType::TASK,
                targetId: 1,
                recipient: $user,
                reminderType: ReminderType::DUE_SOON,
                deadlineAt: Carbon::now('UTC')->startOfHour()->addHours(12),
                title: 'Công việc sắp đến hạn',
                summary: 'Nhắc hạn mẫu: Công việc "Hoàn thiện tài liệu thiết kế" còn dưới 24 giờ trước hạn chót.',
            );
        }
    }
}
