<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'department_task_id',
    'submitted_by',
    'version_no',
    'content',
    'submitted_at',
    'reviewed_by',
    'decision',
    'review_note',
    'reviewed_at',
])]
class DepartmentTaskReport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department_task_id' => 'integer',
            'submitted_by' => 'integer',
            'reviewed_by' => 'integer',
            'version_no' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Parent department task this report belongs to.
     *
     * @return BelongsTo<DepartmentTask, $this>
     */
    public function departmentTask(): BelongsTo
    {
        return $this->belongsTo(DepartmentTask::class, 'department_task_id');
    }

    /**
     * User (manager) who submitted this report version.
     *
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * User (director) who reviewed this report version.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
