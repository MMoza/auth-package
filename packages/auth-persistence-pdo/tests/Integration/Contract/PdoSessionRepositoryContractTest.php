<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration\Contract;

use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PhpAuth\Tests\Contract\SessionRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoSessionRepository::class)]
final class PdoSessionRepositoryContractTest extends DatabaseTestCase
{
    use SessionRepositoryContract;

    protected function sessionRepositoryOnEmptyStorage(): SessionRepositoryInterface
    {
        TestDatabase::reset(self::$pdo);

        return new PdoSessionRepository(self::$pdo);
    }

    protected function persistUser(User $user): void
    {
        (new PdoUserRepository(self::$pdo))->add($user);
    }
}
