<?php

namespace Tests\Feature\Task;

use App\Enums\DepartmentTaskStatus;
use App\Enums\TaskStatus;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskHistory;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Services\Task\AttachmentStorage;
use App\Services\Task\DepartmentTaskService;
use Database\Seeders\DepartmentTaskSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TaskSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class TaskFoundationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pt_01_to_09_task_tables_columns_foreign_keys_and_no_stubs(): void
    {
        // PT-01..PT-04: Tables & ERD columns exist
        $this->assertTrue(Schema::hasTable('tasks'));
        $this->assertTrue(Schema::hasTable('task_submissions'));
        $this->assertTrue(Schema::hasTable('task_attachments'));

        $this->assertTrue(Schema::hasColumns('tasks', [
            'id',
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
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('task_submissions', [
            'id',
            'task_id',
            'submitted_by',
            'version_no',
            'content',
            'submitted_at',
            'reviewed_by',
            'decision',
            'review_note',
            'reviewed_at',
        ]));

        $this->assertTrue(Schema::hasColumns('task_attachments', [
            'id',
            'submission_id',
            'report_id',
            'original_name',
            'storage_path',
            'mime_type',
            'size_bytes',
            'uploaded_by',
        ]));

        // PT-09: No dev-stub artifacts exist in repository
        $this->assertFileDoesNotExist(base_path('tv4-viec-con-v4.zip'));
        $this->assertFileDoesNotExist(database_path('seeders/TaskStubSeeder.php'));
        $this->assertDirectoryDoesNotExist(database_path('dev-stubs'));

        // PT-05 & PT-06: Foreign keys on tasks are enforced
        $this->seed(RoleSeeder::class);
        $director = User::factory()->director()->create();

        try {
            Task::query()->create([
                'department_task_id' => 999999,
                'assigned_to' => $director->id,
                'assigned_by' => $director->id,
                'title' => 'Invalid parent FK',
                'description' => 'Must fail FK',
                'priority' => 'LOW',
                'start_at' => now('UTC'),
                'deadline_at' => now('UTC')->addDay(),
                'status' => TaskStatus::PENDING,
            ]);
            $this->fail('Expected QueryException for invalid tasks.department_task_id FK.');
        } catch (QueryException) {
            // Expected
        }

        // PT-07: Foreign key task_histories.task_id -> tasks.id is enforced
        $taskHistoryFks = Schema::getForeignKeys('task_histories');
        $hasTaskIdFk = false;
        foreach ($taskHistoryFks as $fk) {
            if (($fk['columns'] ?? []) === ['task_id'] && ($fk['foreign_table'] ?? null) === 'tasks') {
                $hasTaskIdFk = true;
                break;
            }
        }
        $this->assertTrue($hasTaskIdFk, 'Expected foreign key task_histories.task_id -> tasks.id.');

        try {
            TaskHistory::query()->create([
                'department_task_id' => null,
                'task_id' => 999999,
                'actor_user_id' => $director->id,
                'action' => 'CREATED',
                'to_status' => TaskStatus::PENDING->value,
                'created_at' => now('UTC'),
            ]);
            $this->fail('Expected QueryException for invalid task_histories.task_id FK.');
        } catch (QueryException) {
            // Expected
        }
    }

    public function test_pt_10_to_15_cross_module_eloquent_relationships_and_exclusive_arc(): void
    {
        Storage::fake('local');

        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $director = User::factory()->director()->create(['username' => 'director.pt10']);
        $this->seed(DepartmentTaskSeeder::class);
        $this->seed(TaskSeeder::class);

        $inProgressParent = DepartmentTask::query()
            ->where('status', DepartmentTaskStatus::IN_PROGRESS->value)
            ->firstOrFail();

        // PT-10 & PT-11: DepartmentTask <-> Task
        $this->assertSame(3, $inProgressParent->tasks()->count());

        $reviewTask = $inProgressParent->tasks()
            ->where('status', TaskStatus::PENDING_REVIEW->value)
            ->with(['departmentTask', 'assignee', 'assigner', 'submissions.submitter', 'submissions.attachments.uploader'])
            ->firstOrFail();

        $this->assertSame($inProgressParent->id, $reviewTask->departmentTask->id);

        // PT-12: Task assignee and assigner belong to the same department
        $this->assertNotNull($reviewTask->assignee);
        $this->assertNotNull($reviewTask->assigner);
        $this->assertSame($inProgressParent->department_id, $reviewTask->assignee->employee->department_id);
        $this->assertSame($inProgressParent->department_id, $reviewTask->assigner->employee->department_id);

        // PT-13 & PT-14: TaskSubmission <-> TaskAttachment
        $this->assertCount(1, $reviewTask->submissions);
        $submission = $reviewTask->submissions->first();
        $this->assertSame($reviewTask->id, $submission->task->id);
        $this->assertSame($reviewTask->assigned_to, $submission->submitter->id);
        $this->assertCount(1, $submission->attachments);

        $attachment = $submission->attachments->first();
        $this->assertSame($submission->id, $attachment->submission->id);
        $this->assertNull($attachment->report_id);
        $this->assertSame($reviewTask->assigned_to, $attachment->uploader->id);

        // PT-15: TaskHistory links cleanly to Task via shared DepartmentTaskService::recordHistory
        $history = app(DepartmentTaskService::class)->recordHistory(
            actor: $reviewTask->assigner,
            action: 'ASSIGNED',
            departmentTaskId: null,
            taskId: $reviewTask->id,
            fromStatus: null,
            toStatus: TaskStatus::PENDING->value,
            newAssigneeId: $reviewTask->assigned_to,
            reason: 'Trưởng phòng phân công công việc con.',
        );

        $this->assertSame($reviewTask->id, $history->task->id);
        $this->assertSame(1, $reviewTask->histories()->count());

        // Exclusive Arc guard on TaskAttachment (cannot have both null or both set)
        $this->expectException(InvalidArgumentException::class);
        TaskAttachment::query()->create([
            'submission_id' => null,
            'report_id' => null,
            'original_name' => 'invalid.txt',
            'storage_path' => 'attachments/invalid.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 10,
            'uploaded_by' => $director->id,
        ]);
    }

    public function test_pt_16_to_22_task_seeder_idempotency_guards_and_production_safety(): void
    {
        Storage::fake('local');

        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $director = User::factory()->director()->create(['username' => 'director.pt16']);
        $department = Department::query()->eligibleForTaskAssignment()->firstOrFail();

        // PT-20: If only PENDING_ACCEPTANCE parent exists, TaskSeeder skips without mutating status
        $pendingOnlyParent = app(DepartmentTaskService::class)->createTask([
            'department_id' => $department->id,
            'title' => 'Chỉ có nhiệm vụ chờ tiếp nhận',
            'description' => 'Chưa được trưởng phòng tiếp nhận',
            'expected_result' => 'Không được phân công công việc con',
            'priority' => 'HIGH',
            'deadline_at' => now('Asia/Ho_Chi_Minh')->addDays(7)->format('Y-m-d H:i:s'),
        ], $director);

        $this->seed(TaskSeeder::class);

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(DepartmentTaskStatus::PENDING_ACCEPTANCE, $pendingOnlyParent->fresh()->status);

        // Now seed DepartmentTaskSeeder (which has an accepted IN_PROGRESS task) + TaskSeeder
        $this->seed(DepartmentTaskSeeder::class);
        $this->seed(TaskSeeder::class);

        $this->assertSame(3, Task::query()->count());
        $this->assertSame(1, TaskSubmission::query()->count());
        $this->assertSame(1, TaskAttachment::query()->count());

        // PT-17: Re-running TaskSeeder is idempotent (no duplicate tasks/submissions/attachments)
        $this->seed(TaskSeeder::class);

        $this->assertSame(3, Task::query()->count());
        $this->assertSame(1, TaskSubmission::query()->count());
        $this->assertSame(1, TaskAttachment::query()->count());
    }

    public function test_pt_22_task_seeder_does_not_seed_in_production(): void
    {
        Storage::fake('local');

        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);
        User::factory()->director()->create(['username' => 'director.pt22']);
        $this->seed(DepartmentTaskSeeder::class);

        $this->app->detectEnvironment(static fn (): string => 'production');
        (new TaskSeeder)->run();

        $this->assertSame(0, Task::query()->count());
        $this->assertSame(0, TaskSubmission::query()->count());
        $this->assertSame(0, TaskAttachment::query()->count());
    }

    public function test_attachment_storage_validates_mime_size_and_stores_privately(): void
    {
        Storage::fake('local');

        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);
        User::factory()->director()->create(['username' => 'director.attach']);
        $this->seed(DepartmentTaskSeeder::class);
        $this->seed(TaskSeeder::class);

        $submission = TaskSubmission::query()->firstOrFail();
        $storage = app(AttachmentStorage::class);

        $validFile = UploadedFile::fake()->create('bao-cao.pdf', 512, 'application/pdf');
        $attachment = $storage->store($validFile, ['submission_id' => $submission->id], $submission->submitted_by);

        $this->assertSame('bao-cao.pdf', $attachment->original_name);
        $this->assertTrue(Storage::disk('local')->exists($attachment->storage_path));

        // Reject unsupported executable/script extension
        $this->expectException(ValidationException::class);
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $storage->store($badFile, ['submission_id' => $submission->id], $submission->submitted_by);
    }
}
