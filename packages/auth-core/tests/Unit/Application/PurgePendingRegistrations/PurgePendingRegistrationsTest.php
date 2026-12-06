<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\PurgePendingRegistrations;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\PurgePendingRegistrations\PurgePendingRegistrations;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryEmailVerificationRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PurgePendingRegistrations::class)]
final class PurgePendingRegistrationsTest extends TestCase
{
    private const int DAY = 86400;

    private FrozenClock $clock;

    private InMemoryEmailVerificationRequestRepository $requests;

    private InMemoryUserRepository $users;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->requests = new InMemoryEmailVerificationRequestRepository();
        $this->users = new InMemoryUserRepository(new OperationLog(), $this->requests);
    }

    public function testDeletesThePendingAccountsWhoseNewestRequestIsOldEnough(): void
    {
        $old = $this->pendingUser('old@example.com', self::DAY * -30);
        $this->request($old, self::DAY * -8);
        $recent = $this->pendingUser('recent@example.com', self::DAY * -30);
        $this->request($recent, self::DAY * -6);

        $deleted = $this->purge(PendingRegistrationPolicy::default());

        self::assertSame(1, $deleted);
        self::assertNull($this->users->findByEmail(Email::fromString('old@example.com')));
        self::assertNotNull($this->users->findByEmail(Email::fromString('recent@example.com')));
    }

    public function testRetentionRunsFromTheNewestRequestNotFromTheCreation(): void
    {
        $user = $this->pendingUser('user@example.com', self::DAY * -30);
        $this->request($user, self::DAY * -2);

        $deleted = $this->purge(PendingRegistrationPolicy::create(self::DAY * 7));

        self::assertSame(0, $deleted);
        self::assertNotNull($this->users->findById($user->id()));
    }

    public function testAPendingAccountWithoutRequestFallsBackToItsCreation(): void
    {
        $old = $this->pendingUser('old@example.com', self::DAY * -8);
        $recent = $this->pendingUser('recent@example.com', self::DAY * -6);

        $deleted = $this->purge(PendingRegistrationPolicy::default());

        self::assertSame(1, $deleted);
        self::assertNull($this->users->findById($old->id()));
        self::assertNotNull($this->users->findById($recent->id()));
    }

    public function testNeverDeletesActiveOrDisabledAccounts(): void
    {
        $active = User::register(
            UserId::fromString('0193a5f0-0000-7000-8000-000000000001'),
            Email::fromString('active@example.com'),
            $this->clock->now()->modify('-' . self::DAY * 30 . ' seconds'),
        );
        $disabled = User::register(
            UserId::fromString('0193a5f0-0000-7000-8000-000000000002'),
            Email::fromString('disabled@example.com'),
            $this->clock->now()->modify('-' . self::DAY * 30 . ' seconds'),
        );
        $disabled->disable($this->clock->now()->modify('-' . self::DAY * 29 . ' seconds'));
        $this->users->add($active);
        $this->users->add($disabled);

        $deleted = $this->purge(PendingRegistrationPolicy::default());

        self::assertSame(0, $deleted);
        self::assertSame(UserStatus::Active, $this->users->findById($active->id())?->status());
        self::assertSame(UserStatus::Disabled, $this->users->findById($disabled->id())?->status());
    }

    private function purge(PendingRegistrationPolicy $policy): int
    {
        return (new PurgePendingRegistrations($this->users, $this->clock, $policy))->execute();
    }

    private function pendingUser(string $email, int $createdOffsetSeconds): User
    {
        $user = User::registerPending(
            UserId::fromString(sprintf(
                '0193a5f0-0000-7000-8000-%012d',
                count($this->users->all()) + 1,
            )),
            Email::fromString($email),
            $this->clock->now()->modify($createdOffsetSeconds . ' seconds'),
        );
        $this->users->add($user);

        return $user;
    }

    private function request(User $user, int $requestedOffsetSeconds): void
    {
        $this->requests->add(EmailVerificationRequest::create(
            $user->id(),
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::generate()),
            $this->clock->now()->modify($requestedOffsetSeconds . ' seconds'),
            EmailVerificationPolicy::default(),
        ));
    }
}
