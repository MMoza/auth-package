<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Contract;

use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Tests\Contract\ExternalIdentityRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryExternalIdentityRepository::class)]
final class InMemoryExternalIdentityRepositoryContractTest extends TestCase
{
    use ExternalIdentityRepositoryContract;

    protected function externalIdentityRepositoryOnEmptyStorage(): ExternalIdentityRepositoryInterface
    {
        return new InMemoryExternalIdentityRepository();
    }

    protected function persistUser(User $user): void
    {
        (new InMemoryUserRepository(new OperationLog()))->add($user);
    }
}
