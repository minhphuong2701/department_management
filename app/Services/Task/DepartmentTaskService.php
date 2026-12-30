<?php

namespace App\Services\Task;

use App\Enums\DepartmentTaskStatus;
use App\Models\DepartmentTask;
use App\Models\TaskHistory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DepartmentTaskService
{
    /**
     * Create a new department-level task in PENDING_ACCEPTANCE status (FR-19).
     *
     * @param  array<string, mixed>  $data
     */
    public function createTask(array $data, User $actor): DepartmentTask
    {
        return DB::transaction(function () use ($data, $actor): DepartmentTask {
            $startAt = isset($data['start_at']) && $data['start_at'] !== ''
                ? Carbon::parse($data['start_at'], config('app.display_timezone', 'Asia/Ho_Chi_Minh'))->utc()
                : now('UTC');

            $deadlineAt = Carbon::parse($data['deadline_at'], config('app.display_timezone', 'Asia/Ho_Chi_Minh'))->utc();

            $task = DepartmentTask::query()->create([
                'department_id' => $data['department_id'],
                'created_by' => $actor->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'expected_result' => $data['expected_result'],
                'priority' => $data['priority'],
                'start_at' => $startAt,
                'deadline_at' => $deadlineAt,
                'status' => DepartmentTaskStatus::PENDING_ACCEPTANCE,
                'accepted_by' => null,
                'accepted_at' => null,
                'issue_note' => null,
                'completed_at' => null,
            ]);

            $this->recordHistory(
                actor: $actor,
                action: 'CREATED',
                departmentTaskId: $task->id,
                taskId: null,
                fromStatus: null,
                toStatus: DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
                reason: 'Giám đốc giao nhiệm vụ mới cho phòng ban.',
            );

            // TODO(TV6): Call NotificationService inside this transaction once merged (NFR-11).

            return $task;
        });
    }

    /**
     * Mandatory acceptance of a department task by its Manager (FR-20, BR-10).
     * Moves status from PENDING_ACCEPTANCE -> IN_PROGRESS.
     */
    public function acceptTask(DepartmentTask $task, User $actor, ?string $acceptanceNote = null): DepartmentTask
    {
        return DB::transaction(function () use ($task, $actor, $acceptanceNote): DepartmentTask {
            $lockedTask = DepartmentTask::query()->lockForUpdate()->findOrFail($task->id);

            if ($lockedTask->status !== DepartmentTaskStatus::PENDING_ACCEPTANCE) {
                throw ValidationException::withMessages([
                    'status' => 'Nhiệm vụ không ở trạng thái chờ tiếp nhận nên không thể xác nhận tiếp nhận.',
                ]);
            }

            $oldStatus = $lockedTask->status->value;
            $note = $acceptanceNote !== null && trim($acceptanceNote) !== '' ? trim($acceptanceNote) : null;

            $lockedTask->update([
                'status' => DepartmentTaskStatus::IN_PROGRESS,
                'accepted_by' => $actor->id,
                'accepted_at' => now('UTC'),
                'issue_note' => $note,
            ]);

            $this->recordHistory(
                actor: $actor,
                action: 'ACCEPTED',
                departmentTaskId: $lockedTask->id,
                taskId: null,
                fromStatus: $oldStatus,
                toStatus: DepartmentTaskStatus::IN_PROGRESS->value,
                reason: $note ?? 'Trưởng phòng đã xác nhận tiếp nhận nhiệm vụ.',
            );

            // TODO(TV6): Call NotificationService inside this transaction once merged (NFR-11).

            return $lockedTask->refresh();
        });
    }

    /**
     * Shared history logger for both TV3 (department_tasks) and TV4 (tasks).
     * Enforces the Exclusive Arc rule: exactly one of departmentTaskId or taskId must be set.
     */
    public function recordHistory(
        User $actor,
        string $action,
        ?int $departmentTaskId = null,
        ?int $taskId = null,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?int $oldAssigneeId = null,
        ?int $newAssigneeId = null,
        ?string $reason = null,
    ): TaskHistory {
        if (($departmentTaskId !== null) === ($taskId !== null)) {
            throw new InvalidArgumentException(
                'Each task history entry must specify exactly one of departmentTaskId or taskId.'
            );
        }

        return TaskHistory::query()->create([
            'department_task_id' => $departmentTaskId,
            'task_id' => $taskId,
            'actor_user_id' => $actor->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'old_assignee_id' => $oldAssigneeId,
            'new_assignee_id' => $newAssigneeId,
            'reason' => $reason,
            'created_at' => now('UTC'),
        ]);
    }
}
