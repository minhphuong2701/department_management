<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * ERD03 / SDD 5.2 (TV3 — FR-22, FR-23, BR-06, BR-09).
     */
    public function up(): void
    {
        Schema::create('department_task_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_task_id')
                ->constrained('department_tasks')
                ->restrictOnDelete();
            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->text('content');
            $table->dateTime('submitted_at');
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('decision', 32)->nullable();
            $table->text('review_note')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['department_task_id', 'version_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department_task_reports');
    }
};
