<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration\Contract;

use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PhpAuth\Tests\Contract\CredentialRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoCredentialRepository::class)]
final class PdoCredentialRepositoryContractTest extends DatabaseTestCase
{
    use CredentialRepositoryContract;

    protected function credentialRepositoryOnEmptyStorage(): CredentialRepositoryInterface
    {
        TestDatabase::reset(self::$pdo);

        return new PdoCredentialRepository(self::$pdo);
    }

    protected function persistUser(User $user): void
    {
        (new PdoUserRepository(self::$pdo))->add($user);
    }
}
