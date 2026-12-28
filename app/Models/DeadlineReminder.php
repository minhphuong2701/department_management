<?php

namespace App\Models;

use App\Enums\NotificationTargetType;
use App\Enums\ReminderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['target_type', 'target_id', 'recipient_id', 'reminder_type', 'deadline_at', 'event_key', 'created_at'])]
class DeadlineReminder extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_type' => NotificationTargetType::class,
            'target_id' => 'integer',
            'recipient_id' => 'integer',
            'reminder_type' => ReminderType::class,
            'deadline_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
