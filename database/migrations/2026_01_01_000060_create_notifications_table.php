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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 191);
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('title', 255);
            $table->text('summary');
            $table->string('target_type', 64);
            $table->unsignedBigInteger('target_id');
            $table->dateTime('read_at')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['event_key', 'user_id'], 'notifications_event_user_unique');
            $table->index(['user_id', 'read_at', 'created_at'], 'notifications_user_read_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
