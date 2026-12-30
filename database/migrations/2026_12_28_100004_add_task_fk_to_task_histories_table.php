<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FOREIGN_KEY_NAME = 'task_histories_task_id_foreign';

    /**
     * Run the migrations.
     *
     * Deferred dependency from Prompt 10.3: attaches task_histories.task_id -> tasks.id
     * (restrictOnDelete) now that TV4's tasks table exists (ERD02 / BR-09).
     */
    public function up(): void
    {
        if (! Schema::hasTable('task_histories') || ! Schema::hasTable('tasks')) {
            return;
        }

        if ($this->hasTaskForeignKey()) {
            return;
        }

        Schema::table('task_histories', function (Blueprint $table): void {
            $table->foreign('task_id', self::FOREIGN_KEY_NAME)
                ->references('id')
                ->on('tasks')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('task_histories')) {
            return;
        }

        if (! $this->hasTaskForeignKey()) {
            return;
        }

        Schema::table('task_histories', function (Blueprint $table): void {
            $table->dropForeign(['task_id']);
        });
    }

    private function hasTaskForeignKey(): bool
    {
        foreach (Schema::getForeignKeys('task_histories') as $foreignKey) {
            if (($foreignKey['columns'] ?? []) === ['task_id']) {
                return true;
            }
        }

        return false;
    }
};
