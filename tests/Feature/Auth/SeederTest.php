<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\User;
use Database\Seeders\DevelopmentUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        putenv('DEV_ADMIN_PASSWORD');
        putenv('DEV_DIRECTOR_PASSWORD');
        parent::tearDown();
    }

    public function test_development_user_seeder_skips_when_env_passwords_are_missing(): void
    {
        putenv('DEV_ADMIN_PASSWORD=');
        putenv('DEV_DIRECTOR_PASSWORD=');

        $this->seed(RoleSeeder::class);
        $this->seed(DevelopmentUserSeeder::class);

        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_development_user_seeder_creates_admin_and_director_without_overwriting_existing(): void
    {
        putenv('DEV_ADMIN_PASSWORD=InitialAdmin#Pass1');
        putenv('DEV_DIRECTOR_PASSWORD=InitialDirector#Pass1');

        $this->seed(RoleSeeder::class);
        $this->seed(DevelopmentUserSeeder::class);

        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('users', 2);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $director = User::query()->where('username', 'director')->firstOrFail();

        $this->assertTrue($admin->hasRole(RoleCode::ADMIN));
        $this->assertTrue($director->hasRole(RoleCode::DIRECTOR));
        $this->assertTrue(Hash::check('InitialAdmin#Pass1', $admin->password));
        $this->assertTrue(Hash::check('InitialDirector#Pass1', $director->password));

        // Re-running with different env passwords must NOT duplicate or overwrite existing passwords.
        putenv('DEV_ADMIN_PASSWORD=ChangedAdmin#Pass2');
        putenv('DEV_DIRECTOR_PASSWORD=ChangedDirector#Pass2');

        $this->seed(DevelopmentUserSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertTrue(Hash::check('InitialAdmin#Pass1', $admin->fresh()->password));
        $this->assertTrue(Hash::check('InitialDirector#Pass1', $director->fresh()->password));
    }

    public function test_development_user_seeder_does_not_create_accounts_in_production(): void
    {
        putenv('DEV_ADMIN_PASSWORD=ProdTest#Pass1');
        putenv('DEV_DIRECTOR_PASSWORD=ProdTest#Pass2');

        $this->seed(RoleSeeder::class);

        $this->app->detectEnvironment(static fn (): string => 'production');
        (new DevelopmentUserSeeder)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
