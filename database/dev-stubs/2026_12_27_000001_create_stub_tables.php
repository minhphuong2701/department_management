<?php

// BẢNG TẠM thay cho phần TV2, TV3 - KHÔNG COMMIT
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('manager_employee_id')->nullable();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('department_id')->constrained('departments');
            $table->string('full_name');
        });

        Schema::create('department_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments');
            $table->string('title');
            $table->dateTime('start_at');
            $table->dateTime('deadline_at');
        });

        Schema::create('department_task_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_task_id')->constrained('department_tasks');
        });
    }

    public function down(): void
    {
        foreach (['department_task_reports', 'department_tasks', 'employees', 'departments'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
