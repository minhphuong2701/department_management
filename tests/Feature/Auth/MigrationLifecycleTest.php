<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TestingDatabaseGuard;
use Tests\TestCase;

/**
 * Tests full migration, rollback, and remigrate lifecycle outside of RefreshDatabase
 * transactions so MySQL DDL implicit commits never interfere with test transactions.
 */
class MigrationLifecycleTest extends TestCase
{
    protected function tearDown(): void
    {
        // Ensure testing database is left migrated and RefreshDatabase re-evaluates cleanly.
        if (Schema::hasTable('migrations') === false || Schema::hasTable('users') === false) {
            Artisan::call('migrate');
        }
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_migrations_run_from_empty_database_rollback_and_remigrate_in_dependency_order(): void
    {
        // Guard already ran in setUpTraits(); re-verify explicitly before DDL operations.
        TestingDatabaseGuard::assertCurrentApplicationIsSafe($this->app);
        $this->assertNotSame('workvia', DB::getDatabaseName());

        // 1. Start from empty database cleanly.
        $wipeExit = Artisan::call('db:wipe');
        $this->assertSame(0, $wipeExit);
        $this->assertFalse(Schema::hasTable('roles'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('audit_logs'));

        // 2. Migrate from scratch (roles -> users -> cache/jobs -> audit_logs).
        $migrateExit = Artisan::call('migrate');
        $this->assertSame(0, $migrateExit);
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('audit_logs'));

        // 3. Rollback in reverse FK dependency order (audit_logs -> jobs/cache -> users -> roles).
        $rollbackExit = Artisan::call('migrate:rollback');
        $this->assertSame(0, $rollbackExit);
        $this->assertFalse(Schema::hasTable('audit_logs'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('roles'));

        // 4. Remigrate cleanly after rollback.
        $remigrateExit = Artisan::call('migrate');
        $this->assertSame(0, $remigrateExit);
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('audit_logs'));
    }
}
