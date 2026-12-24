<?php

namespace Database\Factories;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Data-layer factory for User records.
 *
 * Note: Per SRS 2.1 (FR-04, BR-01), MANAGER and EMPLOYEE accounts require a linked
 * employees profile (owned by TV2). The manager() and employee() states here are
 * intended strictly for data-layer/unit tests until TV2 integrates EmployeeFactory.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Cached password hash reused across factory calls for test performance.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn (): int => $this->resolveRoleId(RoleCode::EMPLOYEE),
            'username' => fake()->unique()->regexify('[a-z][a-z0-9_]{5,20}'),
            'password' => static::$password ??= Hash::make('TempTestPass#2026'),
            'is_active' => true,
            'must_change_password' => true,
            'session_version' => 1,
        ];
    }

    public function forRole(RoleCode $roleCode): static
    {
        return $this->state(fn (): array => [
            'role_id' => $this->resolveRoleId($roleCode),
        ]);
    }

    public function admin(): static
    {
        return $this->forRole(RoleCode::ADMIN);
    }

    public function director(): static
    {
        return $this->forRole(RoleCode::DIRECTOR);
    }

    public function manager(): static
    {
        return $this->forRole(RoleCode::MANAGER);
    }

    public function employee(): static
    {
        return $this->forRole(RoleCode::EMPLOYEE);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    public function mustChangePassword(bool $required = true): static
    {
        return $this->state(fn (): array => [
            'must_change_password' => $required,
        ]);
    }

    private function resolveRoleId(RoleCode $roleCode): int
    {
        return Role::query()->firstOrCreate(
            ['code' => $roleCode->value],
            ['name' => $roleCode->label()],
        )->id;
    }
}
