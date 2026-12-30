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
     * ERD03 / SDD 5.2 (TV4 — FR-28, NFR-10).
     * Runs after task_submissions and TV3 (department_task_reports).
     */
    public function up(): void
    {
        Schema::create('task_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->nullable()->constrained('task_submissions')->restrictOnDelete();
            $table->foreignId('report_id')->nullable()->constrained('department_task_reports')->restrictOnDelete();
            $table->string('original_name', 255);
            $table->string('storage_path', 512)->unique();
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE task_attachments ADD CONSTRAINT chk_task_attachments_owner
                CHECK ((submission_id IS NOT NULL AND report_id IS NULL)
                    OR (submission_id IS NULL AND report_id IS NOT NULL))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_attachments');
    }
};
