<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Contract;

use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Tests\Contract\SessionRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemorySessionRepository::class)]
final class InMemorySessionRepositoryContractTest extends TestCase
{
    use SessionRepositoryContract;

    protected function sessionRepositoryOnEmptyStorage(): SessionRepositoryInterface
    {
        return new InMemorySessionRepository(new OperationLog());
    }

    protected function persistUser(User $user): void
    {
        (new InMemoryUserRepository(new OperationLog()))->add($user);
    }
}
