<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_testing_database_is_isolated_from_development_workvia_database(): void
    {
        $this->assertNotSame('workvia', DB::getDatabaseName());
        $this->assertSame('testing', app()->environment());
    }

    public function test_foundation_tables_and_columns_match_erd01(): void
    {
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasColumns('roles', [
            'id', 'code', 'name', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'role_id', 'username', 'password', 'is_active',
            'must_change_password', 'session_version', 'created_at', 'updated_at',
        ]));

        // Default Laravel fields excluded by Workvia ERD01 must not exist.
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertFalse(Schema::hasColumn('users', 'email'));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));

        $this->assertTrue(Schema::hasTable('audit_logs'));
        $this->assertTrue(Schema::hasColumns('audit_logs', [
            'id', 'actor_user_id', 'action', 'target_type',
            'target_id', 'safe_metadata', 'created_at',
        ]));
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));
    }

    public function test_migrations_can_rollback_and_remigrate_cleanly_in_testing_database(): void
    {
        $this->assertNotSame('workvia', DB::getDatabaseName());

        Artisan::call('migrate:rollback');

        $this->assertFalse(Schema::hasTable('audit_logs'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('roles'));

        Artisan::call('migrate');

        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('audit_logs'));
    }
}
