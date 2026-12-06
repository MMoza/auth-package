<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Contract;

use PhpAuth\Core\Contracts\Persistence\EmailVerificationRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Tests\Support\InMemoryEmailVerificationRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Tests\Contract\EmailVerificationRequestRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryEmailVerificationRequestRepository::class)]
final class InMemoryEmailVerificationRequestRepositoryContractTest extends TestCase
{
    use EmailVerificationRequestRepositoryContract;

    protected function emailVerificationRequestsOnEmptyStorage(): EmailVerificationRequestRepositoryInterface
    {
        return new InMemoryEmailVerificationRequestRepository();
    }

    protected function persistUser(User $user): void
    {
        (new InMemoryUserRepository(new OperationLog()))->add($user);
    }
}
