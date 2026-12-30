<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'department_task_id',
    'assigned_to',
    'assigned_by',
    'title',
    'description',
    'priority',
    'start_at',
    'deadline_at',
    'progress_note',
    'status',
    'completed_at',
])]
class Task extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TaskStatus::PENDING->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department_task_id' => 'integer',
            'assigned_to' => 'integer',
            'assigned_by' => 'integer',
            'status' => TaskStatus::class,
            'start_at' => 'datetime',
            'deadline_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Parent department task (TV3) that this individual task belongs to.
     *
     * @return BelongsTo<DepartmentTask, $this>
     */
    public function departmentTask(): BelongsTo
    {
        return $this->belongsTo(DepartmentTask::class, 'department_task_id');
    }

    /**
     * Employee user this task is assigned to.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Manager user who assigned this task.
     *
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /**
     * Versioned result submissions for this task.
     *
     * @return HasMany<TaskSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class)->orderBy('version_no');
    }

    /**
     * Audit history entries for this individual task (TV3 shared table).
     *
     * @return HasMany<TaskHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(TaskHistory::class, 'task_id');
    }
}
