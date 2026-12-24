<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestingDatabaseGuard;

class TestingDatabaseGuardTest extends TestCase
{
    public function test_allows_sqlite_in_memory_in_testing_environment(): void
    {
        TestingDatabaseGuard::assertSafeConfiguration('testing', 'sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $this->addToAssertionCount(1);
    }

    public function test_allows_dedicated_local_mysql_workvia_testing_database(): void
    {
        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'workvia_testing',
            'username' => 'workvia_test_user',
        ]);

        $this->addToAssertionCount(1);
    }

    public function test_rejects_development_workvia_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('workvia');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'workvia',
            'username' => 'workvia_test_user',
        ]);
    }

    public function test_rejects_unknown_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('unknown_db');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'unknown_db',
            'username' => 'workvia_test_user',
        ]);
    }

    public function test_rejects_production_environment(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('production');

        TestingDatabaseGuard::assertSafeConfiguration('production', 'sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
    }

    public function test_rejects_root_or_non_dedicated_mysql_user(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('root');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'workvia_testing',
            'username' => 'root',
        ]);
    }

    public function test_rejects_non_local_mysql_host(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('10.0.0.50');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '10.0.0.50',
            'database' => 'workvia_testing',
            'username' => 'workvia_test_user',
        ]);
    }

    public function test_rejects_file_based_sqlite_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('database.sqlite');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'sqlite', [
            'driver' => 'sqlite',
            'database' => 'database/database.sqlite',
        ]);
    }
}
