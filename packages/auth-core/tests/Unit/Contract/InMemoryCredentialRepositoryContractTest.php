<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Contract;

use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Tests\Contract\CredentialRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryCredentialRepository::class)]
final class InMemoryCredentialRepositoryContractTest extends TestCase
{
    use CredentialRepositoryContract;

    protected function credentialRepositoryOnEmptyStorage(): CredentialRepositoryInterface
    {
        return new InMemoryCredentialRepository(new OperationLog());
    }

    protected function persistUser(User $user): void
    {
        (new InMemoryUserRepository(new OperationLog()))->add($user);
    }
}
