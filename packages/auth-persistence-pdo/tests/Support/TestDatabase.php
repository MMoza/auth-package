<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Support;

use PDO;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;

/**
 * Connection to the MySQL server used by the integration tests.
 *
 * The defaults match docker-compose.yml. Every value can be overridden with the
 * PHP_AUTH_TEST_DSN, PHP_AUTH_TEST_USER and PHP_AUTH_TEST_PASSWORD environment
 * variables.
 */
final class TestDatabase
{
    private const array DATA_TABLES = [
        'sessions',
        'credentials',
        'external_identities',
        'password_reset_requests',
        'email_verification_requests',
        'users',
    ];

    private const array SCHEMA_TABLES = [
        'sessions',
        'credentials',
        'external_identities',
        'password_reset_requests',
        'email_verification_requests',
        'users',
        'php_auth_migrations',
    ];

    public static function connect(): PDO
    {
        $dsn = self::env('PHP_AUTH_TEST_DSN', 'mysql:host=127.0.0.1;port=3306;dbname=php_auth_test;charset=utf8mb4');
        $username = self::env('PHP_AUTH_TEST_USER', 'php_auth');
        $password = self::env('PHP_AUTH_TEST_PASSWORD', 'php_auth');

        return PdoConnectionFactory::create($dsn, $username, $password);
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false || $value === '' ? $default : $value;
    }

    public static function migrate(PDO $pdo): void
    {
        (new PdoMigrationRunner($pdo))->migrate();
    }

    public static function reset(PDO $pdo): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        foreach (self::DATA_TABLES as $table) {
            $pdo->exec('TRUNCATE TABLE ' . $table);
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    public static function dropSchema(PDO $pdo): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        foreach (self::SCHEMA_TABLES as $table) {
            $pdo->exec('DROP TABLE IF EXISTS ' . $table);
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * @return list<string>
     */
    public static function appliedVersions(PDO $pdo): array
    {
        $statement = $pdo->query('SELECT version FROM php_auth_migrations ORDER BY version');

        if ($statement === false) {
            return [];
        }

        $versions = [];

        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $version) {
            if (is_string($version)) {
                $versions[] = $version;
            }
        }

        return $versions;
    }
}
