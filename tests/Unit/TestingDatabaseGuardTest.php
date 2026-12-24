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
            'url' => null,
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
            'url' => '',
        ]);

        $this->addToAssertionCount(1);
    }

    public function test_rejects_db_url_override(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_URL');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'workvia_testing',
            'username' => 'workvia_test_user',
            'url' => 'mysql://workvia_user:secret@127.0.0.1:3306/workvia',
        ]);
    }

    public function test_rejects_read_write_connection_overrides(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('read/write');

        TestingDatabaseGuard::assertSafeConfiguration('testing', 'mysql', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'workvia_testing',
            'username' => 'workvia_test_user',
            'write' => ['host' => '127.0.0.1'],
        ]);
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

    public function test_verifies_live_mysql_session_database_and_user(): void
    {
        TestingDatabaseGuard::assertVerifiedMysqlSession('workvia_testing', 'workvia_test_user@localhost');
        TestingDatabaseGuard::assertVerifiedMysqlSession('workvia_testing', 'workvia_test_user@127.0.0.1');

        $this->addToAssertionCount(1);
    }

    public function test_rejects_unsafe_live_mysql_session_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('workvia');

        TestingDatabaseGuard::assertVerifiedMysqlSession('workvia', 'workvia_test_user@localhost');
    }

    public function test_rejects_unsafe_live_mysql_session_user(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('workvia_user@localhost');

        TestingDatabaseGuard::assertVerifiedMysqlSession('workvia_testing', 'workvia_user@localhost');
    }
}
