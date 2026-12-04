<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\PdoTransactionManager;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;

#[CoversClass(PdoTransactionManager::class)]
final class PdoTransactionManagerTest extends DatabaseTestCase
{
    private PdoTransactionManager $transactions;

    private PdoUserRepository $users;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transactions = new PdoTransactionManager(self::$pdo);
        $this->users = new PdoUserRepository(self::$pdo);
    }

    public function testCommitsAndReturnsTheResult(): void
    {
        $result = $this->transactions->transactional(function (): string {
            $this->users->add($this->user('0193a5f0-0000-7000-8000-000000000001', 'user@example.com'));

            return 'done';
        });

        self::assertSame('done', $result);
        self::assertNotNull($this->users->findByEmail(Email::fromString('user@example.com')));
    }

    public function testRollsBackAndRethrows(): void
    {
        $this->expectException(RuntimeException::class);

        try {
            $this->transactions->transactional(function (): void {
                $this->users->add($this->user('0193a5f0-0000-7000-8000-000000000001', 'user@example.com'));

                throw new RuntimeException('The operation failed.');
            });
        } finally {
            self::assertNull($this->users->findByEmail(Email::fromString('user@example.com')));
            self::assertFalse(self::$pdo->inTransaction());
        }
    }

    private function user(string $id, string $email): User
    {
        return User::register(
            UserId::fromString($id),
            Email::fromString($email),
            new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')),
        );
    }
}
