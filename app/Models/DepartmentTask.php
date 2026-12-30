<?php

namespace App\Models;

use App\Enums\DepartmentTaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'department_id',
    'created_by',
    'title',
    'description',
    'expected_result',
    'priority',
    'start_at',
    'deadline_at',
    'status',
    'accepted_by',
    'accepted_at',
    'issue_note',
    'completed_at',
])]
class DepartmentTask extends Model
{
    /**
     * Default attribute values aligned with ERD02.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department_id' => 'integer',
            'created_by' => 'integer',
            'accepted_by' => 'integer',
            'status' => DepartmentTaskStatus::class,
            'start_at' => 'datetime',
            'deadline_at' => 'datetime',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Department assigned to execute this task.
     * Note: App\Models\Department is owned by TV2.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Director who created and assigned this task.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Department manager who confirmed acceptance of this task.
     *
     * @return BelongsTo<User, $this>
     */
    public function acceptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    /**
     * Individual sub-tasks broken down from this department task (TV4).
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'department_task_id');
    }

    /**
     * Versioned reports submitted for this department task.
     *
     * @return HasMany<DepartmentTaskReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(DepartmentTaskReport::class, 'department_task_id');
    }

    /**
     * Audit history entries for this department task.
     *
     * @return HasMany<TaskHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(TaskHistory::class, 'department_task_id');
    }
}
