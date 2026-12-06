<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration\Contract;

use PhpAuth\Core\Contracts\Persistence\EmailVerificationRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Persistence\Pdo\PdoEmailVerificationRequestRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PhpAuth\Tests\Contract\EmailVerificationRequestRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoEmailVerificationRequestRepository::class)]
final class PdoEmailVerificationRequestRepositoryContractTest extends DatabaseTestCase
{
    use EmailVerificationRequestRepositoryContract;

    protected function emailVerificationRequestsOnEmptyStorage(): EmailVerificationRequestRepositoryInterface
    {
        TestDatabase::reset(self::$pdo);

        return new PdoEmailVerificationRequestRepository(self::$pdo);
    }

    protected function persistUser(User $user): void
    {
        (new PdoUserRepository(self::$pdo))->add($user);
    }
}
