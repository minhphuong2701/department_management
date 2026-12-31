<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

#[Fillable([
    'organizer_id',
    'title',
    'description',
    'start_at',
    'end_at',
    'location_or_link',
    'status',
    'summary',
    'version_no',
    'cancelled_at',
    'completed_at',
])]
class Meeting extends Model
{
    /**
     * Bảng meetings không sử dụng cặp cột created_at và updated_at theo ERD.
     */
    public $timestamps = false;

    /**
     * Bảo đảm thời gian kết thúc luôn lớn hơn thời gian bắt đầu trên mọi driver DB (SQLite & MySQL).
     */
    protected static function booted(): void
    {
        static::saving(function (self $meeting): void {
            if ($meeting->start_at !== null && $meeting->end_at !== null && $meeting->end_at->lessThanOrEqualTo($meeting->start_at)) {
                throw new InvalidArgumentException('Thời gian kết thúc cuộc họp phải lớn hơn thời gian bắt đầu.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organizer_id' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'version_no' => 'integer',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Tài khoản người tạo và điều phối cuộc họp.
     *
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * Danh sách người được mời tham gia cuộc họp.
     *
     * @return HasMany<MeetingParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(MeetingParticipant::class, 'meeting_id');
    }
}
