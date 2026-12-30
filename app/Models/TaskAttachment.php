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
     * Task submission this attachment belongs to (when owned by TV4 submission).
     *
     * @return BelongsTo<TaskSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(TaskSubmission::class, 'submission_id');
    }

    /**
     * Department task report this attachment belongs to (when owned by TV3 report).
     *
     * @return BelongsTo<DepartmentTaskReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(DepartmentTaskReport::class, 'report_id');
    }

    /**
     * User who uploaded this attachment.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
