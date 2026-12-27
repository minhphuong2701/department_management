<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_be_created_with_valid_defaults_casts_and_hashed_password(): void
    {
        $this->seed(RoleSeeder::class);
        $adminRole = Role::query()->where('code', RoleCode::ADMIN->value)->firstOrFail();

        $user = new User;
        $user->role_id = $adminRole->id;
        $user->username = 'admin_demo';
        $user->password = 'Secret#Password123';
        $user->save();

        $fresh = $user->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame('admin_demo', $fresh->username);
        $this->assertTrue($fresh->is_active);
        $this->assertTrue($fresh->must_change_password);
        $this->assertSame(1, $fresh->session_version);
        $this->assertNotSame('Secret#Password123', $fresh->password);
        $this->assertTrue(Hash::check('Secret#Password123', $fresh->password));
        $this->assertSame($adminRole->id, $fresh->role->id);
        $this->assertTrue($fresh->hasRole(RoleCode::ADMIN));
        $this->assertFalse($fresh->hasRole(RoleCode::DIRECTOR));
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->admin()->create(['username' => 'unique_user']);

        $this->expectException(QueryException::class);

        User::factory()->director()->create(['username' => 'unique_user']);
    }

    public function test_user_cannot_reference_non_existent_role(): void
    {
        $this->expectException(QueryException::class);

        $user = new User;
        $user->role_id = 999999;
        $user->username = 'orphan_role_user';
        $user->password = 'Secret#Password123';
        $user->save();
    }

    public function test_password_is_hidden_from_serialized_output(): void
    {
        $user = User::factory()->admin()->create();

        $serialized = $user->toArray();
        $json = $user->toJson();

        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertStringNotContainsString('"password":', $json);
        $this->assertStringNotContainsString($user->password, $json);
    }

    public function test_inactive_and_must_change_password_factory_states_work(): void
    {
        $user = User::factory()
            ->director()
            ->inactive()
            ->mustChangePassword(false)
            ->create();

        $this->assertFalse($user->fresh()->is_active);
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue($user->fresh()->hasRole(RoleCode::DIRECTOR));
    }

    public function test_mass_assignment_blocks_privilege_escalation_fields(): void
    {
        $this->seed(RoleSeeder::class);
        $adminRole = Role::query()->where('code', RoleCode::ADMIN->value)->firstOrFail();
        $employeeRole = Role::query()->where('code', RoleCode::EMPLOYEE->value)->firstOrFail();

        $user = User::factory()->forRole(RoleCode::EMPLOYEE)->create([
            'is_active' => true,
            'must_change_password' => true,
            'session_version' => 1,
        ]);

        $user->fill([
            'username' => 'updated_username',
            'role_id' => $adminRole->id,
            'is_active' => false,
            'must_change_password' => false,
            'session_version' => 99,
        ]);
        $user->save();

        $fresh = $user->fresh();
        $this->assertSame('updated_username', $fresh->username);
        $this->assertSame($employeeRole->id, $fresh->role_id);
        $this->assertTrue($fresh->is_active);
        $this->assertTrue($fresh->must_change_password);
        $this->assertSame(1, $fresh->session_version);
    }

    public function test_role_cannot_be_deleted_when_referenced_by_user(): void
    {
        $user = User::factory()->admin()->create();

        $this->expectException(QueryException::class);

        $user->role->delete();
    }
}
