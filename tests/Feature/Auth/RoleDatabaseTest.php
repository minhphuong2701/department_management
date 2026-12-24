<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_can_be_created_and_casts_code_to_enum(): void
    {
        $role = Role::query()->create([
            'code' => RoleCode::ADMIN->value,
            'name' => RoleCode::ADMIN->label(),
        ]);

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'code' => 'ADMIN',
            'name' => 'Quản trị viên',
        ]);
        $this->assertSame(RoleCode::ADMIN, $role->fresh()->code);
    }

    public function test_role_code_must_be_unique(): void
    {
        Role::query()->create([
            'code' => RoleCode::DIRECTOR->value,
            'name' => RoleCode::DIRECTOR->label(),
        ]);

        $this->expectException(QueryException::class);

        Role::query()->create([
            'code' => RoleCode::DIRECTOR->value,
            'name' => 'Duplicate Director',
        ]);
    }

    public function test_role_seeder_creates_four_fixed_roles_idempotently(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseCount('roles', 4);
        foreach (RoleCode::cases() as $roleCode) {
            $this->assertDatabaseHas('roles', [
                'code' => $roleCode->value,
                'name' => $roleCode->label(),
            ]);
        }
    }

    public function test_role_has_many_users_relationship(): void
    {
        $this->seed(RoleSeeder::class);
        $adminRole = Role::query()->where('code', RoleCode::ADMIN->value)->firstOrFail();

        $userA = User::factory()->admin()->create();
        $userB = User::factory()->admin()->create();

        $this->assertCount(2, $adminRole->users);
        $this->assertTrue($adminRole->users->contains($userA));
        $this->assertTrue($adminRole->users->contains($userB));
    }
}
