<?php

use App\Enums\DepartmentTaskStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * ERD02 / SDD 5.2 (TV3 — FR-19..FR-23, BR-04, BR-06, BR-09).
     * Runs after TV1 (users) and TV2 (departments, employees).
     */
    public function up(): void
    {
        Schema::create('department_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id');
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('title', 255);
            $table->text('description');
            $table->text('expected_result');
            $table->string('priority', 32);
            $table->dateTime('start_at');
            $table->dateTime('deadline_at');
            $table->string('status', 32)->default(DepartmentTaskStatus::PENDING_ACCEPTANCE->value);
            $table->foreignId('accepted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('accepted_at')->nullable();
            $table->text('issue_note')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'status', 'deadline_at']);

            // Attach FK to departments once TV2's migration has run.
            // If running before TV2 merges, re-run migrate:fresh after merge
            // or add the FK via a follow-up migration.
            if (Schema::hasTable('departments')) {
                $table->foreign('department_id')
                    ->references('id')
                    ->on('departments')
                    ->restrictOnDelete();
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE department_tasks
                 ADD CONSTRAINT chk_department_tasks_deadline_after_start
                 CHECK (deadline_at > start_at)'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department_tasks');
    }
};
