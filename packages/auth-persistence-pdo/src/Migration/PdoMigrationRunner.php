<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Migration;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PhpAuth\Persistence\Pdo\Mapping\DateTimeCodec;
use RuntimeException;

/**
 * Applies the SQL migrations of the package, in order, and records the applied
 * versions in the php_auth_migrations table (ADR 0013).
 *
 * Every migration file must contain a single DDL statement, because MySQL
 * commits DDL implicitly. Run it from a single process, never on every request.
 */
final readonly class PdoMigrationRunner
{
    private const string TRACKING_TABLE = 'php_auth_migrations';

    public function __construct(
        private PDO $pdo,
        private string $directory = __DIR__ . '/../../database/migrations',
    ) {
    }

    public function migrate(): void
    {
        $this->createTrackingTable();

        $applied = $this->appliedVersions();

        foreach ($this->migrationFiles() as $version => $file) {
            if (in_array($version, $applied, true)) {
                continue;
            }

            $sql = file_get_contents($file);

            if ($sql === false) {
                throw new RuntimeException(sprintf('The migration "%s" could not be read.', $file));
            }

            $this->pdo->exec($sql);

            $statement = $this->pdo->prepare(
                'INSERT INTO ' . self::TRACKING_TABLE . ' (version, applied_at) VALUES (:version, :applied_at)',
            );
            $statement->execute([
                'version' => $version,
                'applied_at' => DateTimeCodec::toDatabase(new DateTimeImmutable('now', new DateTimeZone('UTC'))),
            ]);
        }
    }

    private function createTrackingTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS ' . self::TRACKING_TABLE . ' ('
            . ' version VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,'
            . ' applied_at DATETIME(6) NOT NULL,'
            . ' PRIMARY KEY (version)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci',
        );
    }

    /**
     * @return array<string, string> version as key, absolute file path as value
     */
    private function migrationFiles(): array
    {
        $files = glob($this->directory . '/*.sql');

        if ($files === false) {
            throw new RuntimeException(sprintf('The migrations directory "%s" could not be read.', $this->directory));
        }

        $migrations = [];

        foreach ($files as $file) {
            $migrations[basename($file, '.sql')] = $file;
        }

        ksort($migrations);

        return $migrations;
    }

    /**
     * @return list<string>
     */
    private function appliedVersions(): array
    {
        $statement = $this->pdo->query('SELECT version FROM ' . self::TRACKING_TABLE);

        if ($statement === false) {
            throw new RuntimeException('The applied migrations could not be read.');
        }

        $versions = [];

        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $version) {
            if (!is_string($version)) {
                throw new RuntimeException('The applied migrations contain an invalid version.');
            }

            $versions[] = $version;
        }

        return $versions;
    }
}
