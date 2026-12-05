<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration\Contract;

use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Persistence\Pdo\PdoPasswordResetRequestRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PhpAuth\Persistence\Pdo\Tests\Support\TestDatabase;
use PhpAuth\Tests\Contract\PasswordResetRequestRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoPasswordResetRequestRepository::class)]
final class PdoPasswordResetRequestRepositoryContractTest extends DatabaseTestCase
{
    use PasswordResetRequestRepositoryContract;

    protected function passwordResetRequestsOnEmptyStorage(): PasswordResetRequestRepositoryInterface
    {
        TestDatabase::reset(self::$pdo);

        return new PdoPasswordResetRequestRepository(self::$pdo);
    }

    protected function persistUser(User $user): void
    {
        (new PdoUserRepository(self::$pdo))->add($user);
    }
}
