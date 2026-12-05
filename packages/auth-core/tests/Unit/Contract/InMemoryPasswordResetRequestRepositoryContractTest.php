<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Contract;

use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Tests\Support\InMemoryPasswordResetRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Tests\Contract\PasswordResetRequestRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryPasswordResetRequestRepository::class)]
final class InMemoryPasswordResetRequestRepositoryContractTest extends TestCase
{
    use PasswordResetRequestRepositoryContract;

    protected function passwordResetRequestsOnEmptyStorage(): PasswordResetRequestRepositoryInterface
    {
        return new InMemoryPasswordResetRequestRepository();
    }

    protected function persistUser(User $user): void
    {
        (new InMemoryUserRepository(new OperationLog()))->add($user);
    }
}
