<?php

namespace Database\Seeders;

use App\Enums\DepartmentTaskStatus;
use App\Enums\RoleCode;
use App\Models\DepartmentTask;
use App\Models\TaskHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DepartmentTaskSeeder extends Seeder
{
    /**
     * Seed sample department tasks and corresponding history entries for local/testing.
     *
     * Idempotent: safe to re-run without duplicating records.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $director = User::query()
            ->where('username', 'director')
            ->first()
            ?? User::query()
                ->whereHas('role', static fn ($query) => $query->where('code', RoleCode::DIRECTOR->value))
                ->first();

        if (! $director) {
            return;
        }

        $manager = User::query()
            ->whereHas('role', static fn ($query) => $query->where('code', RoleCode::MANAGER->value))
            ->first()
            ?? $director;

        // Use the first real department once TV2's migration & seeder are present.
        $departmentId = Schema::hasTable('departments')
            ? (DB::table('departments')->orderBy('id')->value('id') ?? 1)
            : 1;

        $now = now('UTC');

        $pendingTask = DepartmentTask::query()->firstOrCreate(
            [
                'department_id' => $departmentId,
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
                'department_id' => $departmentId,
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
                'accepted_by' => $manager->id,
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
                'actor_user_id' => $manager->id,
                'from_status' => DepartmentTaskStatus::PENDING_ACCEPTANCE->value,
                'to_status' => DepartmentTaskStatus::IN_PROGRESS->value,
                'old_assignee_id' => null,
                'new_assignee_id' => null,
                'reason' => 'Trưởng phòng đã xác nhận tiếp nhận nhiệm vụ kèm ghi chú vướng mắc.',
                'created_at' => $now->copy()->subDays(2),
            ]
        );
    }
}
