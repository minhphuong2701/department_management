<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || Task::query()->exists()) {
            return;
        }

        // Cần dữ liệu mẫu của TV2 và TV3 chạy trước
        $parent = DB::table('department_tasks')->first();

        if (! $parent) {
            $this->command?->warn('Chưa có nhiệm vụ phòng.');

            return;
        }

        $department = DB::table('departments')->find($parent->department_id);
        $manager = DB::table('employees')->find($department->manager_employee_id);
        $employee = DB::table('employees')
            ->where('department_id', $department->id)
            ->where('id', '!=', $department->manager_employee_id)
            ->whereNotNull('user_id')
            ->first();

        if (! $manager || ! $employee) {
            $this->command?->warn('Phòng cần có trưởng phòng và ít nhất một nhân viên.');

            return;
        }

        $start = Carbon::parse($parent->start_at);

        $base = [
            'department_task_id' => $parent->id,
            'assigned_to' => $employee->user_id,
            'assigned_by' => $manager->user_id,
            'priority' => 'MEDIUM',
            'start_at' => $start,
            'deadline_at' => Carbon::parse($parent->deadline_at),
        ];

        $samples = [
            ['Khảo sát yêu cầu', TaskStatus::IN_PROGRESS],
            ['Soạn tài liệu', TaskStatus::PENDING_REVIEW],
            ['Thiết kế thử', TaskStatus::CANCELLED],
        ];

        foreach ($samples as [$title, $status]) {
            $task = Task::create($base + ['title' => $title, 'description' => $title, 'status' => $status]);

            if ($status !== TaskStatus::PENDING_REVIEW) {
                continue;
            }

            $submission = TaskSubmission::create([
                'task_id' => $task->id,
                'submitted_by' => $employee->user_id,
                'version_no' => 1,
                'content' => 'Em gửi bản tài liệu đầu tiên.',
                'submitted_at' => now(),
            ]);

            $path = 'attachments/mau-ket-qua.txt';
            Storage::disk('local')->put($path, 'Tệp kết quả mẫu');

            TaskAttachment::create([
                'submission_id' => $submission->id,
                'original_name' => 'ket-qua.txt',
                'storage_path' => $path,
                'mime_type' => 'text/plain',
                'size_bytes' => Storage::disk('local')->size($path),
                'uploaded_by' => $employee->user_id,
            ]);
        }
    }
}
