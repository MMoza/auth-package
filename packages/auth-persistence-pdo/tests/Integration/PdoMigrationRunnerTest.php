<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use PDO;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdoMigrationRunner::class)]
final class PdoMigrationRunnerTest extends TestCase
{
    private static PDO $pdo;

    public static function setUpBeforeClass(): void
    {
        self::$pdo = TestDatabase::connect();
    }

    protected function setUp(): void
    {
        TestDatabase::dropSchema(self::$pdo);
    }

    public function testAppliesEveryPendingMigration(): void
    {
        (new PdoMigrationRunner(self::$pdo))->migrate();

        self::assertSame(self::migrationFiles(), TestDatabase::appliedVersions(self::$pdo));
    }

    public function testCreatesTheTables(): void
    {
        (new PdoMigrationRunner(self::$pdo))->migrate();

        $statement = self::$pdo->query(
            'SHOW TABLES WHERE Tables_in_php_auth_test IN'
            . " ('users', 'credentials', 'sessions', 'external_identities', 'email_verification_requests')",
        );
        self::assertNotFalse($statement);
        self::assertCount(5, $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testDoesNotApplyMigrationsTwice(): void
    {
        $runner = new PdoMigrationRunner(self::$pdo);
        $runner->migrate();

        $runner->migrate();

        self::assertSame(self::migrationFiles(), TestDatabase::appliedVersions(self::$pdo));
    }

    /**
     * @return list<string>
     */
    private static function migrationFiles(): array
    {
        $files = glob(dirname(__DIR__, 2) . '/database/migrations/*.sql');
        self::assertNotFalse($files);

        $versions = array_map(static fn (string $file): string => basename($file, '.sql'), $files);
        sort($versions);

        return $versions;
    }
}
