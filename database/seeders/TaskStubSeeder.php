<?php

// Dữ liệu tạm cho bảng tạm - KHÔNG COMMIT
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TaskStubSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || DB::table('departments')->exists()) {
            return;
        }

        $this->call(RoleSeeder::class);

        $department = DB::table('departments')->insertGetId(['name' => 'Phòng thử']);
        $employees = [];

        foreach (['MANAGER' => 'stub_manager', 'EMPLOYEE' => 'stub_employee'] as $role => $username) {
            $user = new User;
            $user->role_id = DB::table('roles')->where('code', $role)->value('id');
            $user->username = $username;
            $user->password = Str::random(32);
            $user->save();

            $employees[$role] = DB::table('employees')->insertGetId([
                'user_id' => $user->id,
                'department_id' => $department,
                'full_name' => $username,
            ]);
        }

        DB::table('departments')->where('id', $department)->update(['manager_employee_id' => $employees['MANAGER']]);

        DB::table('department_tasks')->insert([
            'department_id' => $department,
            'title' => 'Nhiệm vụ thử',
            'start_at' => now(),
            'deadline_at' => now()->addWeek(),
        ]);

        $this->call(TaskSeeder::class);
    }
}
