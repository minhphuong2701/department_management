<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the 4 fixed Workvia roles idempotently using RoleCode enum.
     */
    public function run(): void
    {
        foreach (RoleCode::cases() as $roleCode) {
            Role::query()->updateOrCreate(
                ['code' => $roleCode->value],
                ['name' => $roleCode->label()],
            );
        }
    }
}
