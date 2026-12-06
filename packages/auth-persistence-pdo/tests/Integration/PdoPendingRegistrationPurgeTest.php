<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\PdoEmailVerificationRequestRepository;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PdoUserRepository::class)]
final class PdoPendingRegistrationPurgeTest extends DatabaseTestCase
{
    private const int DAY = 86400;

    private PdoUserRepository $users;

    private PdoEmailVerificationRequestRepository $requests;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->users = new PdoUserRepository(self::$pdo);
        $this->requests = new PdoEmailVerificationRequestRepository(self::$pdo);
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
    }

    public function testDeletesThePendingAccountsWhoseNewestRequestIsOldEnough(): void
    {
        $old = $this->pendingUser('old@example.com', $this->days(-30));
        $this->request($old, $this->days(-8));
        $recent = $this->pendingUser('recent@example.com', $this->days(-30));
        $this->request($recent, $this->days(-6));

        $deleted = $this->users->purgePendingVerification($this->days(-7));

        self::assertSame(1, $deleted);
        self::assertNull($this->users->findByEmail(Email::fromString('old@example.com')));
        self::assertNotNull($this->users->findByEmail(Email::fromString('recent@example.com')));
    }

    public function testDeletesTheNewestRequestTogetherWithTheAccount(): void
    {
        $user = $this->pendingUser('user@example.com', $this->days(-30));
        $this->request($user, $this->days(-8));

        $this->users->purgePendingVerification($this->days(-7));

        $statement = self::$pdo->query('SELECT COUNT(*) FROM email_verification_requests');
        self::assertNotFalse($statement);
        self::assertSame(0, (int) $statement->fetchColumn());
    }

    public function testAPendingAccountWithoutRequestFallsBackToItsCreation(): void
    {
        $old = $this->pendingUser('old@example.com', $this->days(-8));
        $recent = $this->pendingUser('recent@example.com', $this->days(-6));

        $deleted = $this->users->purgePendingVerification($this->days(-7));

        self::assertSame(1, $deleted);
        self::assertNull($this->users->findById($old->id()));
        self::assertNotNull($this->users->findById($recent->id()));
    }

    public function testNeverDeletesActiveOrDisabledAccounts(): void
    {
        $createdAt = $this->days(-30);
        $active = User::register(
            UserId::fromString('0193a5f0-0000-7000-8000-000000000001'),
            Email::fromString('active@example.com'),
            $createdAt,
        );
        $disabled = User::register(
            UserId::fromString('0193a5f0-0000-7000-8000-000000000002'),
            Email::fromString('disabled@example.com'),
            $createdAt,
        );
        $disabled->disable($createdAt->modify('+1 hour'));
        $this->users->add($active);
        $this->users->add($disabled);

        $deleted = $this->users->purgePendingVerification($this->days(-7));

        self::assertSame(0, $deleted);
        self::assertNotNull($this->users->findById($active->id()));
        self::assertNotNull($this->users->findById($disabled->id()));
    }

    private function pendingUser(string $email, DateTimeImmutable $createdAt): User
    {
        $user = User::registerPending(
            UserId::fromString(sprintf(
                '0193a5f0-0000-7000-8000-%012d',
                $this->countUsers() + 1,
            )),
            Email::fromString($email),
            $createdAt,
        );
        $this->users->add($user);

        return $user;
    }

    private function request(User $user, DateTimeImmutable $requestedAt): void
    {
        $this->requests->add(EmailVerificationRequest::create(
            $user->id(),
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::generate()),
            $requestedAt,
            EmailVerificationPolicy::default(),
        ));
    }

    private function countUsers(): int
    {
        $statement = self::$pdo->query('SELECT COUNT(*) FROM users');
        self::assertNotFalse($statement);

        return (int) $statement->fetchColumn();
    }

    private function days(int $days): DateTimeImmutable
    {
        return $this->now->modify($days * self::DAY . ' seconds');
    }
}
