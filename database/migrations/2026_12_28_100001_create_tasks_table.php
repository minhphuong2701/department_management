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
     * ERD02 / SDD 5.2 (TV4 — FR-24..FR-27, FR-31, BR-04, BR-05, BR-09).
     * Runs after TV1 (users) and TV3 (department_tasks).
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_task_id')->constrained('department_tasks')->restrictOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 255);
            $table->text('description');
            $table->string('priority', 32);
            $table->dateTime('start_at');
            $table->dateTime('deadline_at');
            $table->text('progress_note')->nullable();
            $table->string('status', 32);
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['assigned_to', 'status', 'deadline_at']);
            $table->index(['department_task_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tasks ADD CONSTRAINT chk_tasks_time CHECK (deadline_at > start_at)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
