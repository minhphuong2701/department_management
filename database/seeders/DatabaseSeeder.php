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
            ]);
        }

        // Integration hook for TV3-TV6 seeders (Tasks, Meetings, Notifications).
    }
}
