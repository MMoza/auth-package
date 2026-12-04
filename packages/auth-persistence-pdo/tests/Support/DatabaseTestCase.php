<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Support;

use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Base class for tests that need the MySQL schema in a known state.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected static PDO $pdo;

    public static function setUpBeforeClass(): void
    {
        self::$pdo = TestDatabase::connect();
        TestDatabase::migrate(self::$pdo);
    }

    protected function setUp(): void
    {
        TestDatabase::reset(self::$pdo);
    }
}
