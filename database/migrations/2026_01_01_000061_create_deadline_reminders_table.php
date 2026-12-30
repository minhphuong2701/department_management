<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deadline_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('target_type', 32);
            $table->unsignedBigInteger('target_id');
            $table->foreignId('recipient_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('reminder_type', 32);
            $table->dateTime('deadline_at');
            $table->string('event_key', 191);
            $table->dateTime('created_at')->useCurrent();

            $table->unique(
                ['target_type', 'target_id', 'recipient_id', 'reminder_type', 'deadline_at'],
                'deadline_reminders_unique_key'
            );
            $table->index('event_key', 'deadline_reminders_event_key_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deadline_reminders');
    }
};
