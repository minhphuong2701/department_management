<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organizer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title', 255);
            $table->text('description');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('location_or_link', 512);
            $table->string('status', 32);
            $table->text('summary')->nullable();
            $table->unsignedInteger('version_no');
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->index(['start_at', 'end_at', 'status']);
        });

        // SQLite không hỗ trợ ALTER TABLE ADD CONSTRAINT CHECK; ràng buộc thời gian được thực thi ở cả MySQL CHECK và Meeting model.
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE meetings ADD CONSTRAINT chk_meetings_end_after_start CHECK (end_at > start_at)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
