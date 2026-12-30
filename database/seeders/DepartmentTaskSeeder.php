<?php

namespace Database\Seeders;

use App\Enums\DepartmentTaskStatus;
use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\Employee;
use App\Models\TaskHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentTaskSeeder extends Seeder
{
    /**
     * Seed sample department tasks and corresponding history entries for local/testing.
     *
     * Idempotent: requires real active Director and active Department with an active Manager
     * from DevelopmentUserSeeder / OrganizationSeeder; never hardcodes IDs or substitutes roles.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $director = User::query()
            ->where('username', 'director')
            ->where('is_active', true)
            ->whereHas('role', static fn ($query) => $query->where('code', RoleCode::DIRECTOR->value))
            ->first()
            ?? User::query()
                ->where('is_active', true)
                ->whereHas('role', static fn ($query) => $query->where('code', RoleCode::DIRECTOR->value))
                ->orderBy('id')
                ->first();

        if (! ($director instanceof User)) {
            return;
        }

        $department = Department::query()
            ->where('is_active', true)
            ->whereNotNull('manager_employee_id')
            ->with('manager.user.role')
            ->orderBy('id')
            ->get()
            ->first(static function (Department $dept): bool {
                $managerEmployee = $dept->manager;

                return $managerEmployee instanceof Employee
                    && $managerEmployee->is_active
                    && $managerEmployee->department_id === $dept->id
                    && $managerEmployee->user instanceof User
                    && $managerEmployee->user->is_active
                    && $managerEmployee->user->hasRole(RoleCode::MANAGER);
            });

        if (! ($department instanceof Department)) {
            return;
        }

        $managerUser = $department->manager->user;

        DB::transaction(function () use ($director, $department, $managerUser): void {
            $now = now('UTC');

            $pendingTask = DepartmentTask::query()->firstOrCreate(
                [
                    'department_id' => $department->id,
                    'title' => 'Xây dựng kế hoạch hoạt động quý I',
                ],
                [
                    'created_by' => $director->id,
                    'description' => 'Tổng hợp mục tiêu, nguồn lực và lộ trình triển khai các hạng mục trọng tâm trong quý I.',
                    'expected_result' => 'Tài liệu kế hoạch quý I đầy đủ KPI, mốc thời gian và phân công đầu mối.',
                    'priority' => 'HIGH',
                    'start_at' => $now->copy()->subDays(1),
                    'deadline_at' => $now->copy()->addDays(14),
                    'status' => DepartmentTaskStatus::PENDING_ACCEPTANCE,
                    'accepted_by' => null,
                    'accepted_at' => null,
                    'issue_note' => null,
                    'completed_at' => null,
                ]
            );

            TaskHistory::query()->firstOrCreate(
                [
                    'department_task_id' => $pendingTask->id,
                    'task_id' => null,
                    'action' => 'CREATED',
                ],
                [
                    'actor_user_id' => $director->id,
                    'from_status' => null,
                    'to_status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
                    'old_assignee_id' => null,
                    'new_assignee_id' => null,
                    'reason' => 'Giám đốc giao nhiệm vụ mới cho phòng ban.',
                    'created_at' => $now->copy()->subDays(1),
                ]
            );

            $inProgressTask = DepartmentTask::query()->firstOrCreate(
                [
                    'department_id' => $department->id,
                    'title' => 'Rà soát quy trình vận hành nội bộ',
                ],
                [
                    'created_by' => $director->id,
                    'description' => 'Đánh giá lại các quy trình phối hợp hiện hành và đề xuất điểm cần tối ưu.',
                    'expected_result' => 'Báo cáo tổng hợp các điểm nghẽn và phương án cải tiến quy trình.',
                    'priority' => 'MEDIUM',
                    'start_at' => $now->copy()->subDays(3),
                    'deadline_at' => $now->copy()->addDays(10),
                    'status' => DepartmentTaskStatus::IN_PROGRESS,
                    'accepted_by' => $managerUser->id,
                    'accepted_at' => $now->copy()->subDays(2),
                    'issue_note' => 'Đang chờ các tổ chuyên môn bổ sung số liệu thực tế của tháng trước.',
                    'completed_at' => null,
                ]
            );

            TaskHistory::query()->firstOrCreate(
                [
                    'department_task_id' => $inProgressTask->id,
                    'task_id' => null,
                    'action' => 'CREATED',
                ],
                [
                    'actor_user_id' => $director->id,
                    'from_status' => null,
                    'to_status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
                    'old_assignee_id' => null,
                    'new_assignee_id' => null,
                    'reason' => 'Giám đốc giao nhiệm vụ mới cho phòng ban.',
                    'created_at' => $now->copy()->subDays(3),
                ]
            );

            TaskHistory::query()->firstOrCreate(
                [
                    'department_task_id' => $inProgressTask->id,
                    'task_id' => null,
                    'action' => 'ACCEPTED',
                ],
                [
                    'actor_user_id' => $managerUser->id,
                    'from_status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
                    'to_status' => DepartmentTaskStatus::IN_PROGRESS->value,
                    'old_assignee_id' => null,
                    'new_assignee_id' => null,
                    'reason' => 'Trưởng phòng đã xác nhận tiếp nhận nhiệm vụ kèm ghi chú vướng mắc.',
                    'created_at' => $now->copy()->subDays(2),
                ]
            );
        });
    }
}
