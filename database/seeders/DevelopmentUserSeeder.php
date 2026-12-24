<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DevelopmentUserSeeder extends Seeder
{
    /**
     * Seed baseline ADMIN and DIRECTOR accounts for local/testing environments only.
     *
     * MANAGER and EMPLOYEE accounts are intentionally omitted here because SRS 2.1
     * (FR-04, BR-01) mandates an associated employees profile (managed by TV2).
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $accounts = [
            [
                'username' => 'admin',
                'role' => RoleCode::ADMIN,
                'password' => env('DEV_ADMIN_PASSWORD'),
            ],
            [
                'username' => 'director',
                'role' => RoleCode::DIRECTOR,
                'password' => env('DEV_DIRECTOR_PASSWORD'),
            ],
        ];

        foreach ($accounts as $account) {
            $password = is_string($account['password']) ? trim($account['password']) : '';
            if ($password === '') {
                continue;
            }

            if (User::query()->where('username', $account['username'])->exists()) {
                continue;
            }

            $role = Role::query()->where('code', $account['role']->value)->firstOrFail();

            $user = new User;
            $user->role_id = $role->id;
            $user->username = $account['username'];
            $user->password = $password;
            $user->is_active = true;
            $user->must_change_password = true;
            $user->session_version = 1;
            $user->save();
        }
    }
}
