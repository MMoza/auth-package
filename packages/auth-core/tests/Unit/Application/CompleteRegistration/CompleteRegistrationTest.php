<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\CompleteRegistration;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\CompleteRegistration\CompleteRegistration;
use PhpAuth\Core\Application\StartRegistration\StartRegistration;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationToken;
use PhpAuth\Core\Domain\Identity\InvalidEmailVerificationTokenException;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Core\EmailVerification;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryEmailVerificationRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Core\Tests\Support\RecordingEmailVerificationSender;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompleteRegistration::class)]
final class CompleteRegistrationTest extends TestCase
{
    private const string PASSWORD = 'a fourth correct horse battery';

    private FrozenClock $clock;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemoryEmailVerificationRequestRepository $requests;

    private RecordingEmailVerificationSender $sender;

    private EmailVerification $verification;

    private CompleteRegistration $completeRegistration;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->credentials = new InMemoryCredentialRepository(new OperationLog());
        $this->requests = new InMemoryEmailVerificationRequestRepository();
        $this->sender = new RecordingEmailVerificationSender();
        $this->verification = new EmailVerification(
            $this->requests,
            $this->sender,
            EmailVerificationPolicy::default(),
        );
        $this->completeRegistration = new CompleteRegistration(
            $this->users,
            $this->credentials,
            $this->verification,
            new FakePasswordHasher(new OperationLog()),
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
        );
    }

    public function testVerifiesTheEmailSetsThePasswordAndRemovesTheRequest(): void
    {
        $token = $this->startRegistration();

        $this->completeRegistration->execute($token, self::PASSWORD);

        $user = $this->users->all()[0];
        self::assertSame(UserStatus::Active, $user->status());
        self::assertTrue($user->canAuthenticate());

        self::assertCount(1, $this->credentials->all());
        self::assertSame('fake$' . self::PASSWORD, $this->credentials->all()[0]->passwordHash()->toString());
        self::assertTrue($this->credentials->all()[0]->userId()->equals($user->id()));

        self::assertSame([], $this->requests->all());
    }

    public function testTheTokenCannotBeUsedTwice(): void
    {
        $token = $this->startRegistration();
        $this->completeRegistration->execute($token, self::PASSWORD);

        $this->expectException(InvalidEmailVerificationTokenException::class);

        $this->completeRegistration->execute($token, self::PASSWORD);
    }

    public function testRejectsAnUnknownToken(): void
    {
        $this->startRegistration();

        $this->expectException(InvalidEmailVerificationTokenException::class);

        $this->completeRegistration->execute(EmailVerificationToken::generate()->toString(), self::PASSWORD);
    }

    public function testRejectsAMalformedToken(): void
    {
        $this->startRegistration();

        $this->expectException(InvalidEmailVerificationTokenException::class);

        $this->completeRegistration->execute('not-a-token', self::PASSWORD);
    }

    public function testRejectsAnExpiredToken(): void
    {
        $token = $this->startRegistration();
        $this->clock->set($this->clock->now()->modify('+86400 seconds'));

        $this->expectException(InvalidEmailVerificationTokenException::class);

        $this->completeRegistration->execute($token, self::PASSWORD);
    }

    public function testRejectsAWeakPasswordAndKeepsTheAccountPending(): void
    {
        $token = $this->startRegistration();

        try {
            $this->completeRegistration->execute($token, 'short');
            self::fail('The weak password was accepted.');
        } catch (InvalidPasswordException) {
        }

        self::assertSame(UserStatus::PendingVerification, $this->users->all()[0]->status());
        self::assertCount(1, $this->requests->all());
        self::assertSame([], $this->credentials->all());
    }

    public function testRejectsAnAccountThatIsNotPending(): void
    {
        $token = $this->startRegistration();
        $this->users->all()[0]->verifyEmail($this->clock->now());

        $this->expectException(InvalidEmailVerificationTokenException::class);

        $this->completeRegistration->execute($token, self::PASSWORD);
    }

    private function startRegistration(): string
    {
        $start = new StartRegistration(
            $this->users,
            $this->verification,
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
        );
        $start->execute('user@example.com');

        return $this->sender->lastToken();
    }
}
