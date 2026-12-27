<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * ERD02 / SDD 5.2 (TV3 — FR-19..FR-31, BR-08, BR-09).
     * Shared history table for both department_tasks (TV3) and tasks (TV4).
     */
    public function up(): void
    {
        Schema::create('task_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('task_id')->nullable();
            $table->foreignId('department_task_id')
                ->nullable()
                ->constrained('department_tasks')
                ->restrictOnDelete();
            $table->foreignId('actor_user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('action', 64);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->foreignId('old_assignee_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('new_assignee_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->index(['task_id', 'created_at']);
            $table->index(['department_task_id', 'created_at']);

            // Attach FK to tasks once TV4's migration has run.
            // If running before TV4 merges, re-run migrate:fresh after merge
            // or add the FK via a follow-up migration.
            if (Schema::hasTable('tasks')) {
                $table->foreign('task_id')
                    ->references('id')
                    ->on('tasks')
                    ->restrictOnDelete();
            }
        });

        // Exclusive Arc constraint: each history row must belong to exactly
        // one department_task_id OR one task_id (never both null or both set).
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE task_histories
                 ADD CONSTRAINT chk_task_histories_exclusive_arc
                 CHECK (
                     (task_id IS NOT NULL AND department_task_id IS NULL)
                     OR (task_id IS NULL AND department_task_id IS NOT NULL)
                 )'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_histories');
    }
};
