<?php

namespace App\Services\Task;

use App\Enums\DepartmentTaskStatus;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\TaskHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class DepartmentTaskService
{
    /**
     * Chuẩn hóa thời gian người dùng nhập (theo app.display_timezone) hoặc DateTimeInterface
     * sang CarbonImmutable múi giờ UTC, tránh chuyển đổi UTC hai lần.
     */
    public static function parseDisplayDateTimeToUtc(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        try {
            $displayTimezone = (string) config('app.display_timezone', 'Asia/Ho_Chi_Minh');

            return CarbonImmutable::parse($trimmed, $displayTimezone)->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Tạo nhiệm vụ cấp phòng ban mới do Giám đốc giao ở trạng thái PENDING_ACCEPTANCE (FR-19).
     *
     * Kiểm tra lại phòng ban đủ điều kiện dưới khóa hàng (lockForUpdate) và ghi TaskHistory trong cùng transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTask(array $data, User $actor): DepartmentTask
    {
        return DB::transaction(function () use ($data, $actor): DepartmentTask {
            $departmentId = (int) ($data['department_id'] ?? 0);

            $departmentIsEligible = Department::query()
                ->eligibleForTaskAssignment()
                ->whereKey($departmentId)
                ->lockForUpdate()
                ->exists();

            if (! $departmentIsEligible) {
                throw ValidationException::withMessages([
                    'department_id' => 'Phòng ban được chọn không tồn tại, đã ngừng hoạt động hoặc chưa có Trưởng phòng đủ điều kiện tiếp nhận.',
                ]);
            }

            $nowUtc = CarbonImmutable::now('UTC');
            $startAt = self::parseDisplayDateTimeToUtc($data['start_at'] ?? null) ?? $nowUtc;
            $deadlineAt = self::parseDisplayDateTimeToUtc($data['deadline_at'] ?? null);

            if (! ($deadlineAt instanceof CarbonImmutable)) {
                throw ValidationException::withMessages([
                    'deadline_at' => 'Thời hạn hoàn thành không hợp lệ.',
                ]);
            }

            if ($deadlineAt->lessThanOrEqualTo($nowUtc)) {
                throw ValidationException::withMessages([
                    'deadline_at' => 'Thời hạn hoàn thành phải lớn hơn thời điểm hiện tại.',
                ]);
            }

            if ($deadlineAt->lessThanOrEqualTo($startAt)) {
                throw ValidationException::withMessages([
                    'deadline_at' => 'Thời hạn hoàn thành phải sau thời điểm bắt đầu.',
                ]);
            }

            $task = DepartmentTask::query()->create([
                'department_id' => $departmentId,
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
     * Xác nhận tiếp nhận nhiệm vụ phòng ban bắt buộc của Trưởng phòng (FR-20, BR-10).
     *
     * Khóa bản ghi nhiệm vụ và phòng ban trong transaction để kiểm tra lại Trưởng phòng hiện tại,
     * chuyển trạng thái PENDING_ACCEPTANCE -> IN_PROGRESS và ghi lịch sử ACCEPTED.
     *
     * @throws AuthorizationException
     */
    public function acceptTask(DepartmentTask $task, User $actor, ?string $acceptanceNote = null): DepartmentTask
    {
        return DB::transaction(function () use ($task, $actor, $acceptanceNote): DepartmentTask {
            $lockedTask = DepartmentTask::query()->lockForUpdate()->findOrFail($task->id);

            $isCurrentEligibleManager = Department::query()
                ->eligibleForTaskAssignment()
                ->whereKey($lockedTask->department_id)
                ->whereHas('manager', static function (Builder $employeeQuery) use ($actor): void {
                    $employeeQuery->where('employees.user_id', $actor->id);
                })
                ->lockForUpdate()
                ->exists();

            if (! $isCurrentEligibleManager) {
                throw new AuthorizationException(
                    'Bạn không còn là Trưởng phòng hợp lệ của phòng ban đang hoạt động này nên không thể tiếp nhận nhiệm vụ.'
                );
            }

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
                'accepted_at' => CarbonImmutable::now('UTC'),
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
     * Ghi nhận lịch sử thao tác dùng chung cho nhiệm vụ phòng ban (TV3) và công việc cá nhân (TV4).
     *
     * Áp dụng quy tắc Exclusive Arc: chỉ được truyền đúng một trong hai khóa departmentTaskId hoặc taskId.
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
            'created_at' => CarbonImmutable::now('UTC'),
        ]);
    }
}
