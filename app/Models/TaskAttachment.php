<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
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

    protected static function booted(): void
    {
        static::saving(function (self $file) {
            if (is_null($file->submission_id) === is_null($file->report_id)) {
                throw new InvalidArgumentException('Tệp phải gắn với đúng một lần nộp hoặc một báo cáo.');
            }
        });
    }
}
