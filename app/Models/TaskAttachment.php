<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

#[Fillable([
    'submission_id',
    'report_id',
    'original_name',
    'storage_path',
    'mime_type',
    'size_bytes',
    'uploaded_by',
])]
class TaskAttachment extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submission_id' => 'integer',
            'report_id' => 'integer',
            'size_bytes' => 'integer',
            'uploaded_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $file): void {
            if (is_null($file->submission_id) === is_null($file->report_id)) {
                throw new InvalidArgumentException('Tệp phải gắn với đúng một lần nộp hoặc một báo cáo.');
            }
        });
    }

    /**
     * Lần nộp kết quả công việc cá nhân sở hữu tệp đính kèm (Exclusive Arc với report).
     *
     * @return BelongsTo<TaskSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(TaskSubmission::class, 'submission_id');
    }

    /**
     * Báo cáo nhiệm vụ phòng ban sở hữu tệp đính kèm (Exclusive Arc với submission).
     *
     * @return BelongsTo<DepartmentTaskReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(DepartmentTaskReport::class, 'report_id');
    }

    /**
     * Tài khoản người dùng đã tải tệp đính kèm lên hệ thống.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
