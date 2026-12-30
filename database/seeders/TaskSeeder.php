<?php

namespace Database\Seeders;

use App\Enums\DepartmentTaskStatus;
use App\Enums\RoleCode;
use App\Enums\TaskStatus;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TaskSeeder extends Seeder
{
    /**
     * Seed sample individual tasks, submissions, and attachments for local/testing.
     *
     * Requires an accepted (IN_PROGRESS) DepartmentTask in an eligible active Department
     * with an active Manager and at least one active Employee in the same department.
     * Idempotent and never hardcodes IDs or mutates existing DepartmentTask statuses.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $eligibleDepartmentIds = Department::query()
            ->eligibleForTaskAssignment()
            ->pluck('id');

        if ($eligibleDepartmentIds->isEmpty()) {
            return;
        }

        $parent = DepartmentTask::query()
            ->whereIn('department_id', $eligibleDepartmentIds)
            ->where('status', DepartmentTaskStatus::IN_PROGRESS->value)
            ->with('department.manager.user')
            ->orderBy('id')
            ->first();

        if (! ($parent instanceof DepartmentTask)) {
            return;
        }

        $department = $parent->department;
        $managerEmployee = $department?->manager;
        $managerUser = $managerEmployee?->user;

        if (! ($department instanceof Department) || ! ($managerEmployee instanceof Employee) || $managerUser === null) {
            return;
        }

        $employee = Employee::query()
            ->where('department_id', $department->id)
            ->where('id', '!=', $managerEmployee->id)
            ->where('is_active', true)
            ->whereHas('user', static function (Builder $userQuery): void {
                $userQuery
                    ->where('users.is_active', true)
                    ->whereHas('role', static function (Builder $roleQuery): void {
                        $roleQuery->where('roles.code', RoleCode::EMPLOYEE->value);
                    });
            })
            ->with('user')
            ->orderBy('id')
            ->first();

        if (! ($employee instanceof Employee) || $employee->user === null) {
            return;
        }

        $employeeUser = $employee->user;

        DB::transaction(function () use ($parent, $managerUser, $employeeUser): void {
            $samples = [
                ['Khảo sát yêu cầu', TaskStatus::IN_PROGRESS],
                ['Soạn tài liệu', TaskStatus::PENDING_REVIEW],
                ['Thiết kế thử', TaskStatus::CANCELLED],
            ];

            foreach ($samples as [$title, $status]) {
                $task = Task::query()->firstOrCreate(
                    [
                        'department_task_id' => $parent->id,
                        'title' => $title,
                    ],
                    [
                        'assigned_to' => $employeeUser->id,
                        'assigned_by' => $managerUser->id,
                        'description' => $title,
                        'priority' => 'MEDIUM',
                        'start_at' => $parent->start_at,
                        'deadline_at' => $parent->deadline_at,
                        'status' => $status,
                    ]
                );

                if ($status !== TaskStatus::PENDING_REVIEW) {
                    continue;
                }

                $submission = TaskSubmission::query()->firstOrCreate(
                    [
                        'task_id' => $task->id,
                        'version_no' => 1,
                    ],
                    [
                        'submitted_by' => $employeeUser->id,
                        'content' => 'Em gửi bản tài liệu đầu tiên.',
                        'submitted_at' => now('UTC'),
                    ]
                );

                $path = 'attachments/mau-ket-qua.txt';
                if (! Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->put($path, 'Tệp kết quả mẫu');
                }

                TaskAttachment::query()->firstOrCreate(
                    [
                        'storage_path' => $path,
                    ],
                    [
                        'submission_id' => $submission->id,
                        'report_id' => null,
                        'original_name' => 'ket-qua.txt',
                        'mime_type' => 'text/plain',
                        'size_bytes' => Storage::disk('local')->size($path),
                        'uploaded_by' => $employeeUser->id,
                    ]
                );
            }
        });
    }
}
