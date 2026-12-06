<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Application\Exception\EmailVerificationUnavailableException;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\PasswordResetUnavailableException;
use PhpAuth\Core\Application\Exception\RegistrationRequiresVerificationException;
use PhpAuth\Core\Auth;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\EmailVerification;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryEmailVerificationRequestRepository;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemoryPasswordResetRequestRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Core\Tests\Support\RecordingEmailVerificationSender;
use PhpAuth\Core\Tests\Support\RecordingPasswordResetSender;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Auth::class)]
final class AuthTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string PASSWORD = 'correct horse battery staple';
    private const string NEW_PASSWORD = 'another correct horse battery';

    private FrozenClock $clock;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemorySessionRepository $sessions;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private RecordingPasswordResetSender $sender;

    private Auth $auth;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC')));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->credentials = new InMemoryCredentialRepository(new OperationLog());
        $this->sessions = new InMemorySessionRepository(new OperationLog());
        $this->externalIdentities = new InMemoryExternalIdentityRepository();
        $this->sender = new RecordingPasswordResetSender();
        $this->auth = new Auth(
            users: $this->users,
            credentials: $this->credentials,
            sessions: $this->sessions,
            externalIdentities: $this->externalIdentities,
            passwordResetRequests: new InMemoryPasswordResetRequestRepository(),
            transactions: new InMemoryTransactionManager(new OperationLog()),
            clock: $this->clock,
            passwordHasher: new FakePasswordHasher(new OperationLog()),
            idGenerator: new UuidV7Generator($this->clock),
            tokenGenerator: new RandomSessionTokenGenerator(),
            sessionPolicy: SessionExpirationPolicy::create(3600, 1800),
            passwordResetPolicy: PasswordResetPolicy::default(),
            passwordResetSender: $this->sender,
        );
    }

    public function testRegistersAndLogsIn(): void
    {
        $registered = $this->auth->register('User@Example.com', self::PASSWORD);

        $loggedIn = $this->auth->login('user@example.com', self::PASSWORD);

        self::assertTrue($loggedIn->userId->equals($registered->userId));
        self::assertCount(1, $this->sessions->all());
    }

    public function testValidatesAndRevokesASession(): void
    {
        $this->auth->register('user@example.com', self::PASSWORD);
        $loggedIn = $this->auth->login('user@example.com', self::PASSWORD);

        $validated = $this->auth->validateSession($loggedIn->token->toString());

        self::assertNotNull($validated);
        self::assertTrue($validated->userId->equals($loggedIn->userId));

        $this->auth->logout($loggedIn->token->toString());

        self::assertNull($this->auth->validateSession($loggedIn->token->toString()));
    }

    public function testRejectsWrongPassword(): void
    {
        $this->auth->register('user@example.com', self::PASSWORD);

        $this->expectException(InvalidCredentialsException::class);

        $this->auth->login('user@example.com', 'wrong password');
    }

    public function testChangesThePasswordAndRevokesEverySession(): void
    {
        $registered = $this->auth->register('user@example.com', self::PASSWORD);
        $loggedIn = $this->auth->login('user@example.com', self::PASSWORD);

        $this->auth->changePassword($registered->userId->toString(), self::PASSWORD, self::NEW_PASSWORD);

        self::assertNull($this->auth->validateSession($loggedIn->token->toString()));
        self::assertSame(
            $registered->userId->toString(),
            $this->auth->login('user@example.com', self::NEW_PASSWORD)->userId->toString(),
        );
    }

    public function testRevokesOneSessionAndEverySession(): void
    {
        $registered = $this->auth->register('user@example.com', self::PASSWORD);
        $first = $this->auth->login('user@example.com', self::PASSWORD);
        $second = $this->auth->login('user@example.com', self::PASSWORD);
        $firstSessionId = $this->sessions->all()[0]->id()->toString();

        $this->auth->revokeSession($registered->userId->toString(), $firstSessionId);

        self::assertNull($this->auth->validateSession($first->token->toString()));
        self::assertSame(1, $this->auth->revokeAllSessions($registered->userId->toString()));
        self::assertNull($this->auth->validateSession($second->token->toString()));
    }

    public function testReportsWhetherTheAccountHasALocalPassword(): void
    {
        $registered = $this->auth->register('user@example.com', self::PASSWORD);

        self::assertTrue($this->auth->hasLocalPassword($registered->userId->toString()));
        self::assertFalse($this->auth->hasLocalPassword('0193a5f0-0000-7000-8000-000000000099'));
    }

    public function testListsTheExternalIdentitiesOfAnAccount(): void
    {
        $user = User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        );
        $this->users->add($user);
        $this->externalIdentities->add(ExternalIdentity::link(
            $user->id(),
            ProviderId::fromString('keycloak'),
            ExternalSubject::fromString('1092837465'),
            $this->clock->now(),
        ));

        $identities = $this->auth->externalIdentitiesOf(self::USER_ID);

        self::assertCount(1, $identities);
        self::assertSame('keycloak', $identities[0]->providerId()->toString());
    }

    public function testPurgesTheSessionsThatCanNoLongerBeUsed(): void
    {
        $this->auth->register('user@example.com', self::PASSWORD);
        $this->auth->login('user@example.com', self::PASSWORD);
        $this->clock->set($this->clock->now()->modify('+3600 seconds'));

        $deleted = $this->auth->purgeSessions();

        self::assertSame(1, $deleted);
        self::assertSame([], $this->sessions->all());
    }

    public function testPurgesThePendingRegistrationsThatExceedTheRetention(): void
    {
        $user = User::registerPending(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        );
        $this->users->add($user);
        $this->clock->set($this->clock->now()->modify('+7 days +1 second'));

        $deleted = $this->auth->purgePendingRegistrations();

        self::assertSame(1, $deleted);
        self::assertSame([], $this->users->all());
    }

    public function testKeepsThePendingRegistrationsWithinTheRetention(): void
    {
        $this->users->add(User::registerPending(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        ));
        $this->clock->set($this->clock->now()->modify('+6 days'));

        $deleted = $this->auth->purgePendingRegistrations();

        self::assertSame(0, $deleted);
        self::assertCount(1, $this->users->all());
    }

    public function testPurgesTheExpiredPasswordResetRequests(): void
    {
        $this->auth->register('user@example.com', self::PASSWORD);
        $this->auth->requestPasswordReset('user@example.com');
        $this->clock->set($this->clock->now()->modify('+31 minutes'));

        $deleted = $this->auth->purgeExpiredPasswordResetRequests();

        self::assertSame(1, $deleted);
    }

    public function testResetsThePasswordWithTheDeliveredToken(): void
    {
        $this->auth->register('user@example.com', self::PASSWORD);
        $loggedIn = $this->auth->login('user@example.com', self::PASSWORD);

        $this->auth->requestPasswordReset('USER@example.com');
        $this->auth->resetPassword($this->sender->lastToken(), self::NEW_PASSWORD);

        self::assertNull($this->auth->validateSession($loggedIn->token->toString()));

        $loggedInAgain = $this->auth->login('user@example.com', self::NEW_PASSWORD);

        self::assertTrue($loggedInAgain->userId->equals($this->users->all()[0]->id()));
    }

    public function testRequestPasswordResetWithoutSenderThrows(): void
    {
        $auth = new Auth(
            users: $this->users,
            credentials: $this->credentials,
            sessions: $this->sessions,
            externalIdentities: $this->externalIdentities,
            passwordResetRequests: new InMemoryPasswordResetRequestRepository(),
            transactions: new InMemoryTransactionManager(new OperationLog()),
            clock: $this->clock,
            passwordHasher: new FakePasswordHasher(new OperationLog()),
            idGenerator: new UuidV7Generator($this->clock),
            tokenGenerator: new RandomSessionTokenGenerator(),
            sessionPolicy: SessionExpirationPolicy::default(),
            passwordResetPolicy: PasswordResetPolicy::default(),
        );

        $this->expectException(PasswordResetUnavailableException::class);

        $auth->requestPasswordReset('user@example.com');
    }

    public function testStartsAndCompletesAVerifiedRegistration(): void
    {
        $sender = new RecordingEmailVerificationSender();
        $auth = $this->authWithVerification($sender);

        $auth->startRegistration('User@Example.com');

        $pending = $auth->users->findByEmail(Email::fromString('user@example.com'));
        self::assertNotNull($pending);
        self::assertSame(UserStatus::PendingVerification, $pending->status());

        $auth->completeRegistration($sender->lastToken(), self::PASSWORD);

        $user = $auth->users->findByEmail(Email::fromString('user@example.com'));
        self::assertNotNull($user);
        self::assertSame(UserStatus::Active, $user->status());
        self::assertTrue($auth->hasLocalPassword($user->id()->toString()));

        $loggedIn = $auth->login('user@example.com', self::PASSWORD);

        self::assertTrue($loggedIn->userId->equals($user->id()));
    }

    public function testRegisterRequiresVerificationWhenConfigured(): void
    {
        $auth = $this->authWithVerification(new RecordingEmailVerificationSender());

        $this->expectException(RegistrationRequiresVerificationException::class);

        $auth->register('user@example.com', self::PASSWORD);
    }

    public function testStartRegistrationWithoutConfigurationThrows(): void
    {
        $this->expectException(EmailVerificationUnavailableException::class);

        $this->auth->startRegistration('user@example.com');
    }

    public function testCompleteRegistrationWithoutConfigurationThrows(): void
    {
        $this->expectException(EmailVerificationUnavailableException::class);

        $this->auth->completeRegistration(str_repeat('A', 43), self::PASSWORD);
    }

    private function authWithVerification(RecordingEmailVerificationSender $sender): Auth
    {
        return new Auth(
            users: $this->users,
            credentials: $this->credentials,
            sessions: $this->sessions,
            externalIdentities: $this->externalIdentities,
            passwordResetRequests: new InMemoryPasswordResetRequestRepository(),
            transactions: new InMemoryTransactionManager(new OperationLog()),
            clock: $this->clock,
            passwordHasher: new FakePasswordHasher(new OperationLog()),
            idGenerator: new UuidV7Generator($this->clock),
            tokenGenerator: new RandomSessionTokenGenerator(),
            sessionPolicy: SessionExpirationPolicy::create(3600, 1800),
            passwordResetPolicy: PasswordResetPolicy::default(),
            emailVerification: new EmailVerification(
                new InMemoryEmailVerificationRequestRepository(),
                $sender,
                EmailVerificationPolicy::default(),
            ),
        );
    }
}
