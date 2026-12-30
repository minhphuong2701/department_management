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
                TaskSeeder::class,
                NotificationSampleSeeder::class,
            ]);
        }

        // Điểm mở rộng cho các seeder tiếp theo của TV5 (Meetings, Announcements).
    }
}
