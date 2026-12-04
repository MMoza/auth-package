<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration\Contract;

use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PhpAuth\Tests\Contract\UserRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoUserRepository::class)]
final class PdoUserRepositoryContractTest extends DatabaseTestCase
{
    use UserRepositoryContract;

    protected function userRepositoryOnEmptyStorage(): UserRepositoryInterface
    {
        TestDatabase::reset(self::$pdo);

        return new PdoUserRepository(self::$pdo);
    }

    protected function persistUser(User $user): void
    {
        (new PdoUserRepository(self::$pdo))->add($user);
    }
}
