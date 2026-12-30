<?php

namespace App\Models;

use App\Enums\NotificationTargetType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['event_key', 'user_id', 'title', 'summary', 'target_type', 'target_id', 'read_at', 'created_at'])]
class Notification extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'target_id' => 'integer',
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForUser(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function targetTypeEnum(): ?NotificationTargetType
    {
        return NotificationTargetType::tryFrom($this->target_type);
    }

    public function targetUrl(): ?string
    {
        return $this->targetTypeEnum()?->routeUrl($this->target_id);
    }

    public function displayIcon(): string
    {
        return $this->targetTypeEnum()?->icon() ?? 'ti ti-bell';
    }

    public function targetLabel(): string
    {
        return $this->targetTypeEnum()?->label() ?? 'Hệ thống';
    }
}
