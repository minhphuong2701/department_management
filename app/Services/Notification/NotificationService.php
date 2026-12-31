<?php

namespace App\Services\Notification;

use App\Enums\NotificationTargetType;
use App\Enums\ReminderType;
use App\Models\DeadlineReminder;
use App\Models\Notification;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Shared notification service (FR-40, FR-41, FR-55 to FR-57, BR-13, BR-14, NFR-11).
 *
 * Designed to be invoked inside the caller module's DB::transaction() so that if the
 * business transaction rolls back, no orphaned notifications remain.
 */
class NotificationService
{
    /**
     * Create deduplicated personal notifications for active recipients.
     *
     * @param  iterable<int|User>  $recipients
     */
    public function notifyUsers(
        iterable $recipients,
        string $eventKey,
        string $title,
        string $summary,
        NotificationTargetType|string $targetType,
        int $targetId,
    ): int {
        $recipientIds = $this->resolveActiveRecipientIds($recipients);

        if ($recipientIds === []) {
            return 0;
        }

        $targetTypeValue = $targetType instanceof NotificationTargetType
            ? $targetType->value
            : $targetType;

        $nowUtc = Carbon::now('UTC');
        $created = 0;

        foreach ($recipientIds as $userId) {
            $inserted = Notification::query()->insertOrIgnore([
                'event_key' => $eventKey,
                'user_id' => $userId,
                'title' => $title,
                'summary' => $summary,
                'target_type' => $targetTypeValue,
                'target_id' => $targetId,
                'read_at' => null,
                'created_at' => $nowUtc,
            ]);

            if ($inserted > 0) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Convenience helper for sending a notification to a single user.
     */
    public function notifyUser(
        int|User $recipient,
        string $eventKey,
        string $title,
        string $summary,
        NotificationTargetType|string $targetType,
        int $targetId,
    ): bool {
        return $this->notifyUsers([$recipient], $eventKey, $title, $summary, $targetType, $targetId) > 0;
    }

    /**
     * Atomically record a deadline reminder and its corresponding personal notification.
     * Returns true when a new reminder+notification pair was created, false if skipped or duplicate.
     */
    public function recordReminder(
        NotificationTargetType|string $targetType,
        int $targetId,
        int|User $recipient,
        ReminderType|string $reminderType,
        DateTimeInterface $deadlineAt,
        string $title,
        string $summary,
    ): bool {
        $recipientIds = $this->resolveActiveRecipientIds([$recipient]);

        if ($recipientIds === []) {
            return false;
        }

        $recipientId = $recipientIds[0];
        $targetTypeValue = $targetType instanceof NotificationTargetType
            ? $targetType->value
            : $targetType;
        $reminderTypeValue = $reminderType instanceof ReminderType
            ? $reminderType->value
            : $reminderType;

        $deadlineUtc = Carbon::instance($deadlineAt)->utc();
        $eventKey = $this->buildReminderEventKey(
            $targetTypeValue,
            $targetId,
            $recipientId,
            $reminderTypeValue,
            $deadlineUtc
        );
        $nowUtc = Carbon::now('UTC');

        return DB::transaction(function () use (
            $targetTypeValue,
            $targetId,
            $recipientId,
            $reminderTypeValue,
            $deadlineUtc,
            $eventKey,
            $title,
            $summary,
            $nowUtc
        ): bool {
            $inserted = DeadlineReminder::query()->insertOrIgnore([
                'target_type' => $targetTypeValue,
                'target_id' => $targetId,
                'recipient_id' => $recipientId,
                'reminder_type' => $reminderTypeValue,
                'deadline_at' => $deadlineUtc,
                'event_key' => $eventKey,
                'created_at' => $nowUtc,
            ]);

            if ($inserted === 0) {
                return false;
            }

            $created = $this->notifyUsers([$recipientId], $eventKey, $title, $summary, $targetTypeValue, $targetId);

            // Không trả về thành công và không giữ bản ghi nhắc hạn mồ côi khi thông báo cá nhân không được tạo mới.
            if ($created === 0) {
                DeadlineReminder::query()
                    ->where('event_key', $eventKey)
                    ->where('recipient_id', $recipientId)
                    ->delete();

                return false;
            }

            return true;
        });
    }

    /**
     * Build a deterministic event_key for deadline reminders (BR-14).
     */
    public function buildReminderEventKey(
        string $targetType,
        int $targetId,
        int $recipientId,
        string $reminderType,
        DateTimeInterface $deadlineAt,
    ): string {
        $deadlineToken = Carbon::instance($deadlineAt)->utc()->format('YmdHis');

        return sprintf(
            'reminder:%s:%d:%d:%s:%s',
            $targetType,
            $targetId,
            $recipientId,
            $reminderType,
            $deadlineToken
        );
    }

    /**
     * Count unread personal notifications for a user (FR-41).
     */
    public function unreadCountFor(int|User $user): int
    {
        return Notification::query()
            ->forUser($user)
            ->unread()
            ->count();
    }

    /**
     * Normalize, deduplicate, and keep only active user IDs (BR-13).
     *
     * @param  iterable<int|User>  $recipients
     * @return list<int>
     */
    private function resolveActiveRecipientIds(iterable $recipients): array
    {
        $ids = [];

        foreach ($recipients as $recipient) {
            $ids[] = $recipient instanceof User ? $recipient->id : (int) $recipient;
        }

        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }
}
