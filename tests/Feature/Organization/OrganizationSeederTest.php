<?php

namespace Tests\Feature\Organization;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_13_14_15_17_organization_seeder_is_idempotent_and_uses_uppercase_role_codes(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $this->assertSame(3, Position::query()->count());
        $this->assertSame(2, Department::query()->count());
        $this->assertSame(6, Employee::query()->count());
        $this->assertSame(6, User::query()->count());

        $techManagerUser = User::query()->where('username', 'tp.kythuat')->firstOrFail();
        $originalPasswordHash = $techManagerUser->password;
        $this->assertTrue($techManagerUser->hasRole(RoleCode::MANAGER));

        // ORG-17: Every seeded department manager belongs to their own department (BR-01)
        foreach (Department::query()->with('manager.user.role')->get() as $department) {
            $this->assertNotNull($department->manager_employee_id);
            $this->assertSame($department->id, $department->manager->department_id);
            $this->assertTrue($department->manager->user->hasRole(RoleCode::MANAGER));
            $this->assertTrue($department->manager->is_active);
        }

        // ORG-15: Re-running seeder does not create duplicates or overwrite existing credentials
        $this->seed(OrganizationSeeder::class);

        $this->assertSame(3, Position::query()->count());
        $this->assertSame(2, Department::query()->count());
        $this->assertSame(6, Employee::query()->count());
        $this->assertSame(6, User::query()->count());
        $this->assertSame($originalPasswordHash, $techManagerUser->fresh()->password);
    }

    public function test_org_16_organization_seeder_does_not_seed_demo_data_in_production(): void
    {
        $this->seed(RoleSeeder::class);

        $this->app->detectEnvironment(static fn (): string => 'production');
        (new OrganizationSeeder)->run();

        $this->assertSame(0, Position::query()->count());
        $this->assertSame(0, Department::query()->count());
        $this->assertSame(0, Employee::query()->count());
        $this->assertSame(0, User::query()->count());
    }

    public function test_database_seeder_runs_role_and_organization_seeders_in_testing_environment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('roles', 4);
        $this->assertSame(3, Position::query()->count());
        $this->assertSame(2, Department::query()->count());
        $this->assertSame(6, Employee::query()->count());
        $this->assertGreaterThanOrEqual(6, User::query()->count());
    }
}
