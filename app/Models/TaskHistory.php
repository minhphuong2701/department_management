<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

#[Fillable([
    'task_id',
    'department_task_id',
    'actor_user_id',
    'action',
    'from_status',
    'to_status',
    'old_assignee_id',
    'new_assignee_id',
    'reason',
    'created_at',
])]
class TaskHistory extends Model
{
    public const UPDATED_AT = null;

    /**
     * Enforce Exclusive Arc constraint at the model layer in addition to MySQL CHECK:
     * each history row must reference exactly one of task_id or department_task_id.
     */
    protected static function booted(): void
    {
        static::saving(function (self $history): void {
            $hasTask = $history->task_id !== null;
            $hasDepartmentTask = $history->department_task_id !== null;

            if ($hasTask === $hasDepartmentTask) {
                throw new InvalidArgumentException(
                    'A task history record must reference exactly one of department_task_id or task_id.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'task_id' => 'integer',
            'department_task_id' => 'integer',
            'actor_user_id' => 'integer',
            'old_assignee_id' => 'integer',
            'new_assignee_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Parent department task when this entry logs a TV3 department-level task.
     *
     * @return BelongsTo<DepartmentTask, $this>
     */
    public function departmentTask(): BelongsTo
    {
        return $this->belongsTo(DepartmentTask::class, 'department_task_id');
    }

    /**
     * Parent individual task when this entry logs a TV4 sub-task.
     * Note: App\Models\Task is owned by TV4.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * User who performed the recorded action.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Previous assignee user when recording a reassignment event.
     *
     * @return BelongsTo<User, $this>
     */
    public function oldAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'old_assignee_id');
    }

    /**
     * New assignee user when recording a reassignment event.
     *
     * @return BelongsTo<User, $this>
     */
    public function newAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'new_assignee_id');
    }
}
