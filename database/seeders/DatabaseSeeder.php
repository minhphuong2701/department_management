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
            ]);
        }
        $this->call([
    RoleSeeder::class,
    DevelopmentUserSeeder::class,
    OrganizationSeeder::class,
]);

        // Integration hook for TV2-TV6 seeders (Organization, Tasks, Meetings, Notifications).
    }
}
