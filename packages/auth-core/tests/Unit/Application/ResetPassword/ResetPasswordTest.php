<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Application\ResetPassword;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\ResetPassword\ResetPassword;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordException;
use PhpAuth\Core\Domain\Credentials\InvalidPasswordResetTokenException;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;
use PhpAuth\Core\Domain\Credentials\PasswordResetToken;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryPasswordResetRequestRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResetPassword::class)]
final class ResetPasswordTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string CURRENT_PASSWORD = 'correct horse battery staple';
    private const string NEW_PASSWORD = 'another correct horse battery';

    private FrozenClock $clock;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemoryPasswordResetRequestRepository $requests;

    private InMemorySessionRepository $sessions;

    private ResetPassword $resetPassword;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->credentials = new InMemoryCredentialRepository(new OperationLog());
        $this->requests = new InMemoryPasswordResetRequestRepository();
        $this->sessions = new InMemorySessionRepository(new OperationLog());
        $this->resetPassword = new ResetPassword(
            $this->users,
            $this->credentials,
            $this->requests,
            $this->sessions,
            new FakePasswordHasher(new OperationLog()),
            new UuidV7Generator($this->clock),
            $this->clock,
            new InMemoryTransactionManager(new OperationLog()),
        );
    }

    public function testChangesThePasswordAndRevokesEverySession(): void
    {
        $this->seedAccount();
        $token = $this->seedRequest();
        $session = $this->seedSession();

        $this->resetPassword->execute($token, self::NEW_PASSWORD);

        self::assertSame('fake$' . self::NEW_PASSWORD, $this->credentials->all()[0]->passwordHash()->toString());
        self::assertSame([], $this->requests->all());
        self::assertTrue($session->isRevoked());
    }

    public function testCreatesTheCredentialOfAnAccountWithoutOne(): void
    {
        $this->seedAccount(withCredential: false);
        $token = $this->seedRequest();

        $this->resetPassword->execute($token, self::NEW_PASSWORD);

        self::assertCount(1, $this->credentials->all());
        self::assertTrue($this->credentials->all()[0]->userId()->equals(UserId::fromString(self::USER_ID)));
    }

    public function testTheTokenCannotBeUsedTwice(): void
    {
        $this->seedAccount();
        $token = $this->seedRequest();
        $this->resetPassword->execute($token, self::NEW_PASSWORD);

        $this->expectException(InvalidPasswordResetTokenException::class);

        $this->resetPassword->execute($token, self::NEW_PASSWORD);
    }

    public function testRejectsAnUnknownToken(): void
    {
        $this->seedAccount();

        $this->expectException(InvalidPasswordResetTokenException::class);

        $this->resetPassword->execute(PasswordResetToken::generate()->toString(), self::NEW_PASSWORD);
    }

    public function testRejectsAnExpiredToken(): void
    {
        $this->seedAccount();
        $token = $this->seedRequest();
        $this->clock->set($this->clock->now()->modify('+1800 seconds'));

        $this->expectException(InvalidPasswordResetTokenException::class);

        $this->resetPassword->execute($token, self::NEW_PASSWORD);
    }

    public function testRejectsAMalformedToken(): void
    {
        $this->seedAccount();

        $this->expectException(InvalidPasswordResetTokenException::class);

        $this->resetPassword->execute('not-a-token', self::NEW_PASSWORD);
    }

    public function testRejectsADisabledUser(): void
    {
        $user = $this->seedAccount();
        $token = $this->seedRequest();
        $user->disable($this->clock->now());

        $this->expectException(InvalidPasswordResetTokenException::class);

        $this->resetPassword->execute($token, self::NEW_PASSWORD);
    }

    public function testRejectsAWeakPassword(): void
    {
        $this->seedAccount();
        $token = $this->seedRequest();

        $this->expectException(InvalidPasswordException::class);

        $this->resetPassword->execute($token, 'short');
    }

    private function seedAccount(bool $withCredential = true): User
    {
        $user = User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        );
        $this->users->add($user);

        if ($withCredential) {
            $this->credentials->add(Credential::create(
                CredentialId::fromString(self::CREDENTIAL_ID),
                $user->id(),
                HashedPassword::fromString('fake$' . self::CURRENT_PASSWORD),
                $this->clock->now(),
            ));
        }

        return $user;
    }

    private function seedRequest(): string
    {
        $token = PasswordResetToken::generate();
        $this->requests->add(PasswordResetRequest::create(
            UserId::fromString(self::USER_ID),
            HashedPasswordResetToken::fromToken($token),
            $this->clock->now(),
            PasswordResetPolicy::default(),
        ));

        return $token->toString();
    }

    private function seedSession(): Session
    {
        $session = Session::start(
            SessionId::fromString(self::SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken((new RandomSessionTokenGenerator())->generate()),
            $this->clock->now(),
            SessionExpirationPolicy::default(),
        );
        $this->sessions->add($session);

        return $session;
    }
}
