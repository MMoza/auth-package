<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Contract;

use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Tests\Contract\UserRepositoryContract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryUserRepository::class)]
final class InMemoryUserRepositoryContractTest extends TestCase
{
    use UserRepositoryContract;

    protected function userRepositoryOnEmptyStorage(): UserRepositoryInterface
    {
        return new InMemoryUserRepository(new OperationLog());
    }
}
