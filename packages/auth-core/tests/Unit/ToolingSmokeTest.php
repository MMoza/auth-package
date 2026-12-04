<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Temporary test that only verifies the tooling pipeline is wired:
 * the test suite is autoloaded from the monorepo root and the package layout is intact.
 *
 * It must be removed in Sprint 1, once the domain has real tests.
 */
#[CoversNothing]
final class ToolingSmokeTest extends TestCase
{
    public function testPackageSourceDirectoryExists(): void
    {
        self::assertDirectoryExists(dirname(__DIR__, 2) . '/src');
    }
}
