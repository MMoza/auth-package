<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\StartRegistration;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\StartRegistration\StartRegistration;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Core\EmailVerification;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryEmailVerificationRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Core\Tests\Support\RecordingEmailVerificationSender;
use PhpAuth\Core\Tests\Support\RecordingRateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(StartRegistration::class)]
final class StartRegistrationTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private FrozenClock $clock;

    private InMemoryUserRepository $users;

    private InMemoryEmailVerificationRequestRepository $requests;

    private RecordingEmailVerificationSender $sender;

    private EmailVerification $verification;

    private StartRegistration $startRegistration;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->requests = new InMemoryEmailVerificationRequestRepository();
        $this->sender = new RecordingEmailVerificationSender();
        $this->verification = new EmailVerification(
            $this->requests,
            $this->sender,
            EmailVerificationPolicy::default(),
        );
        $this->startRegistration = new StartRegistration(
            $this->users,
            $this->verification,
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
        );
    }

    public function testCreatesAPendingUserAndDeliversTheToken(): void
    {
        $this->startRegistration->execute(' USER@example.com ');

        self::assertCount(1, $this->users->all());
        $user = $this->users->all()[0];
        self::assertSame(UserStatus::PendingVerification, $user->status());
        self::assertSame('user@example.com', $user->email()->toString());

        self::assertCount(1, $this->sender->deliveries());
        self::assertSame('user@example.com', $this->sender->deliveries()[0]['email']);

        $request = $this->requests->findByTokenHash(
            HashedEmailVerificationToken::fromToken(
                EmailVerificationToken::fromString($this->sender->lastToken()),
            ),
        );

        self::assertNotNull($request);
        self::assertTrue($request->userId()->equals($user->id()));
        self::assertEquals($this->clock->now()->modify('+86400 seconds'), $request->expiresAt());
    }

    public function testDoesNothingForAnActiveUser(): void
    {
        $this->seedUser(active: true);

        $this->startRegistration->execute('user@example.com');

        self::assertSame([], $this->sender->deliveries());
        self::assertSame([], $this->requests->all());
        self::assertCount(1, $this->users->all());
    }

    public function testDoesNothingForADisabledUser(): void
    {
        $user = $this->seedUser(active: false);
        $user->disable($this->clock->now());

        $this->startRegistration->execute('user@example.com');

        self::assertSame([], $this->sender->deliveries());
        self::assertSame([], $this->requests->all());
    }

    public function testResendsToAPendingUserAndReplacesTheToken(): void
    {
        $this->startRegistration->execute('user@example.com');
        $first = $this->sender->lastToken();

        $this->startRegistration->execute('user@example.com');
        $second = $this->sender->lastToken();

        self::assertCount(1, $this->requests->all());
        self::assertNull($this->requests->findByTokenHash(
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::fromString($first)),
        ));
        self::assertNotNull($this->requests->findByTokenHash(
            HashedEmailVerificationToken::fromToken(EmailVerificationToken::fromString($second)),
        ));
    }

    public function testRejectsAnInvalidEmail(): void
    {
        $this->expectException(InvalidEmailException::class);

        $this->startRegistration->execute('not-an-email');
    }

    public function testConsumesTheRateLimiterWithTheNormalizedEmail(): void
    {
        $limiter = new RecordingRateLimiter();
        $useCase = new StartRegistration(
            $this->users,
            $this->verification,
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
            $limiter,
        );

        $useCase->execute(' User@Example.com ');

        self::assertSame(['registration:user@example.com'], $limiter->keys());
    }

    public function testStopsWhenTheRateLimitIsExceeded(): void
    {
        $limiter = new RecordingRateLimiter(new TooManyAttemptsException('Too many attempts.'));
        $useCase = new StartRegistration(
            $this->users,
            $this->verification,
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
            $limiter,
        );

        $this->expectException(TooManyAttemptsException::class);

        try {
            $useCase->execute('user@example.com');
        } finally {
            self::assertSame([], $this->sender->deliveries());
        }
    }

    private function seedUser(bool $active): User
    {
        $user = $active
            ? User::register(UserId::fromString(self::USER_ID), Email::fromString('user@example.com'), $this->clock->now())
            : User::registerPending(
                UserId::fromString(self::USER_ID),
                Email::fromString('user@example.com'),
                $this->clock->now(),
            );
        $this->users->add($user);

        return $user;
    }
}
