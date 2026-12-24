<?php

namespace Tests\Support;

use Illuminate\Contracts\Foundation\Application;
use RuntimeException;

class TestingDatabaseGuard
{
    private const ALLOWED_MYSQL_DATABASE = 'workvia_testing';

    private const ALLOWED_MYSQL_USERNAME = 'workvia_test_user';

    /**
     * @var list<string>
     */
    private const ALLOWED_LOCAL_HOSTS = ['127.0.0.1', 'localhost'];

    /**
     * @var list<string>
     */
    private const ALLOWED_MYSQL_CURRENT_USERS = [
        'workvia_test_user@localhost',
        'workvia_test_user@127.0.0.1',
    ];

    /**
     * Validate the resolved Laravel application database configuration and, for MySQL,
     * verify the live session target (SELECT DATABASE(), CURRENT_USER()) strictly BEFORE
     * any destructive test trait (RefreshDatabase, DatabaseMigrations, rollback) runs.
     */
    public static function assertCurrentApplicationIsSafe(Application $app): void
    {
        $envDbUrl = self::resolveEnvironmentDbUrl();
        if ($envDbUrl !== '') {
            throw new RuntimeException(
                'Unsafe testing database configuration: DB_URL override is not permitted in testing.'
            );
        }

        $environment = (string) $app->environment();
        $config = $app->make('config');
        $connectionName = (string) $config->get('database.default', '');
        $connectionConfig = $config->get("database.connections.{$connectionName}");

        if (! is_array($connectionConfig)) {
            throw new RuntimeException(
                "Unsafe testing database configuration: connection [{$connectionName}] is not defined."
            );
        }

        self::assertSafeConfiguration($environment, $connectionName, $connectionConfig);

        if (($connectionConfig['driver'] ?? '') === 'mysql') {
            $connection = $app->make('db')->connection($connectionName);
            $row = $connection->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS current_usr');

            self::assertVerifiedMysqlSession(
                is_object($row) ? (string) ($row->db ?? '') : '',
                is_object($row) ? (string) ($row->current_usr ?? '') : '',
            );
        }
    }

    /**
     * Pure fail-fast validator for resolved testing database configuration.
     *
     * @param  array<string, mixed>  $connectionConfig
     */
    public static function assertSafeConfiguration(
        string $environment,
        string $connectionName,
        array $connectionConfig
    ): void {
        if ($environment !== 'testing') {
            throw new RuntimeException(
                "Unsafe testing environment [{$environment}]: destructive database tests are only allowed in [testing]."
            );
        }

        $url = trim((string) ($connectionConfig['url'] ?? ''));
        if ($url !== '') {
            throw new RuntimeException(
                "Unsafe testing database configuration on [{$connectionName}]: DB_URL override is not permitted."
            );
        }

        if (isset($connectionConfig['read']) || isset($connectionConfig['write'])) {
            throw new RuntimeException(
                "Unsafe testing database configuration on [{$connectionName}]: read/write host overrides are not permitted."
            );
        }

        $driver = (string) ($connectionConfig['driver'] ?? '');
        $database = (string) ($connectionConfig['database'] ?? '');

        if ($driver === 'sqlite') {
            if ($database !== ':memory:') {
                throw new RuntimeException(
                    "Unsafe SQLite testing database [{$database}]: only [:memory:] is permitted."
                );
            }

            return;
        }

        if ($driver === 'mysql') {
            $host = (string) ($connectionConfig['host'] ?? '');
            $username = (string) ($connectionConfig['username'] ?? '');

            if ($database !== self::ALLOWED_MYSQL_DATABASE) {
                throw new RuntimeException(
                    "Unsafe MySQL testing database [{$database}] on connection [{$connectionName}]: only ["
                    .self::ALLOWED_MYSQL_DATABASE.'] is permitted.'
                );
            }

            if (! in_array($host, self::ALLOWED_LOCAL_HOSTS, true)) {
                throw new RuntimeException(
                    "Unsafe MySQL testing host [{$host}]: only local hosts (127.0.0.1, localhost) are permitted."
                );
            }

            if ($username !== self::ALLOWED_MYSQL_USERNAME) {
                throw new RuntimeException(
                    "Unsafe MySQL testing user [{$username}]: only dedicated testing account ["
                    .self::ALLOWED_MYSQL_USERNAME.'] is permitted.'
                );
            }

            return;
        }

        throw new RuntimeException(
            "Unsupported testing database driver [{$driver}] on connection [{$connectionName}]."
        );
    }

    /**
     * Verify the live MySQL session reported by SELECT DATABASE() and SELECT CURRENT_USER().
     */
    public static function assertVerifiedMysqlSession(string $activeDatabase, string $currentUser): void
    {
        if ($activeDatabase !== self::ALLOWED_MYSQL_DATABASE) {
            throw new RuntimeException(
                "Unsafe live MySQL session database [{$activeDatabase}]: expected ["
                .self::ALLOWED_MYSQL_DATABASE.'].'
            );
        }

        if (! in_array($currentUser, self::ALLOWED_MYSQL_CURRENT_USERS, true)) {
            throw new RuntimeException(
                "Unsafe live MySQL session user [{$currentUser}]: only dedicated local testing user is permitted."
            );
        }
    }

    private static function resolveEnvironmentDbUrl(): string
    {
        $candidates = [
            getenv('DB_URL'),
            $_ENV['DB_URL'] ?? null,
            $_SERVER['DB_URL'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return '';
    }
}
