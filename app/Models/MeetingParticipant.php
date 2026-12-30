<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'meeting_id',
    'user_id',
    'response_status',
    'responded_at',
    'is_active_invite',
])]
class MeetingParticipant extends Model
{
    /**
     * Bảng meeting_participants không sử dụng created_at và updated_at theo ERD.
     */
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_id' => 'integer',
            'user_id' => 'integer',
            'responded_at' => 'datetime',
            'is_active_invite' => 'boolean',
        ];
    }

    /**
     * Cuộc họp mà lời mời tham gia này thuộc về.
     *
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class, 'meeting_id');
    }

    /**
     * Tài khoản người dùng được mời tham gia cuộc họp.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
