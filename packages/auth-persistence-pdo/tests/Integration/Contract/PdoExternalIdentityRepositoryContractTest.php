<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration\Contract;

use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Persistence\Pdo\PdoExternalIdentityRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PhpAuth\Tests\Contract\ExternalIdentityRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoExternalIdentityRepository::class)]
final class PdoExternalIdentityRepositoryContractTest extends DatabaseTestCase
{
    use ExternalIdentityRepositoryContract;

    protected function externalIdentityRepositoryOnEmptyStorage(): ExternalIdentityRepositoryInterface
    {
        TestDatabase::reset(self::$pdo);

        return new PdoExternalIdentityRepository(self::$pdo);
    }

    protected function persistUser(User $user): void
    {
        (new PdoUserRepository(self::$pdo))->add($user);
    }
}
