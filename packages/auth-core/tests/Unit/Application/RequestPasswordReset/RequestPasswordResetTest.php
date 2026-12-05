<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\RequestPasswordReset;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Exception\TooManyAttemptsException;
use PhpAuth\Core\Application\RequestPasswordReset\RequestPasswordReset;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\InvalidEmailException;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryPasswordResetRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Core\Tests\Support\RecordingPasswordResetSender;
use PhpAuth\Core\Tests\Support\RecordingRateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RequestPasswordReset::class)]
final class RequestPasswordResetTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';

    private FrozenClock $clock;

    private InMemoryUserRepository $users;

    private InMemoryPasswordResetRequestRepository $requests;

    private RecordingPasswordResetSender $sender;

    private RequestPasswordReset $requestPasswordReset;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->requests = new InMemoryPasswordResetRequestRepository();
        $this->sender = new RecordingPasswordResetSender();
        $this->requestPasswordReset = new RequestPasswordReset(
            $this->users,
            $this->requests,
            $this->sender,
            $this->clock,
            PasswordResetPolicy::default(),
        );
    }

    public function testStoresTheHashAndDeliversTheToken(): void
    {
        $this->seedUser();

        $this->requestPasswordReset->execute('USER@example.com');

        self::assertCount(1, $this->sender->deliveries());
        self::assertSame('user@example.com', $this->sender->deliveries()[0]['email']);

        $token = $this->sender->lastToken();
        $request = $this->requests->findByTokenHash(
            HashedPasswordResetToken::fromToken(PasswordResetToken::fromString($token)),
        );

        self::assertNotNull($request);
        self::assertTrue($request->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertEquals($this->clock->now()->modify('+1800 seconds'), $request->expiresAt());
    }

    public function testDoesNothingForAnUnknownEmail(): void
    {
        $this->requestPasswordReset->execute('unknown@example.com');

        self::assertSame([], $this->sender->deliveries());
        self::assertSame([], $this->requests->all());
    }

    public function testDoesNothingForADisabledUser(): void
    {
        $user = $this->seedUser();
        $user->disable($this->clock->now());

        $this->requestPasswordReset->execute('user@example.com');

        self::assertSame([], $this->sender->deliveries());
        self::assertSame([], $this->requests->all());
    }

    public function testReplacesThePreviousRequestOfTheUser(): void
    {
        $this->seedUser();

        $this->requestPasswordReset->execute('user@example.com');
        $first = $this->sender->lastToken();
        $this->requestPasswordReset->execute('user@example.com');
        $second = $this->sender->lastToken();

        self::assertCount(1, $this->requests->all());
        self::assertNull($this->requests->findByTokenHash(
            HashedPasswordResetToken::fromToken(PasswordResetToken::fromString($first)),
        ));
        self::assertNotNull($this->requests->findByTokenHash(
            HashedPasswordResetToken::fromToken(PasswordResetToken::fromString($second)),
        ));
    }

    public function testRejectsAnInvalidEmail(): void
    {
        $this->expectException(InvalidEmailException::class);

        $this->requestPasswordReset->execute('not-an-email');
    }

    public function testConsumesTheRateLimiterWithTheNormalizedEmail(): void
    {
        $limiter = new RecordingRateLimiter();
        $useCase = new RequestPasswordReset(
            $this->users,
            $this->requests,
            $this->sender,
            $this->clock,
            PasswordResetPolicy::default(),
            $limiter,
        );

        $useCase->execute(' User@Example.com ');

        self::assertSame(['password-reset:user@example.com'], $limiter->keys());
    }

    public function testStopsWhenTheRateLimitIsExceeded(): void
    {
        $limiter = new RecordingRateLimiter(new TooManyAttemptsException('Too many attempts.'));
        $useCase = new RequestPasswordReset(
            $this->users,
            $this->requests,
            $this->sender,
            $this->clock,
            PasswordResetPolicy::default(),
            $limiter,
        );
        $this->seedUser();

        $this->expectException(TooManyAttemptsException::class);

        try {
            $useCase->execute('user@example.com');
        } finally {
            self::assertSame([], $this->sender->deliveries());
        }
    }

    private function seedUser(): User
    {
        $user = User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        );
        $this->users->add($user);

        return $user;
    }
}
