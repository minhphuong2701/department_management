<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                DevelopmentUserSeeder::class,
                OrganizationSeeder::class,
                DepartmentTaskSeeder::class,
            ]);
        }

        // Integration hook for TV4-TV6 seeders (Tasks, Meetings, Notifications).
    }
}
