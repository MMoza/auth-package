<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentity;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentityRequest;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\LocalPasswordRequiredException;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UnlinkExternalIdentity::class)]
final class UnlinkExternalIdentityTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string PASSWORD = 'correct horse battery staple';

    private OperationLog $log;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private InMemorySessionRepository $sessions;

    private FrozenClock $clock;

    private UnlinkExternalIdentity $unlink;

    protected function setUp(): void
    {
        $this->log = new OperationLog();
        $this->users = new InMemoryUserRepository($this->log);
        $this->credentials = new InMemoryCredentialRepository($this->log);
        $this->externalIdentities = new InMemoryExternalIdentityRepository();
        $this->sessions = new InMemorySessionRepository($this->log);
        $this->clock = new FrozenClock(TestProvider::now());
        $this->unlink = new UnlinkExternalIdentity(
            $this->users,
            $this->credentials,
            $this->externalIdentities,
            $this->sessions,
            new FakePasswordHasher($this->log),
            $this->clock,
            new InMemoryTransactionManager($this->log),
        );
    }

    public function testRemovesTheLinkAndRevokesEverySession(): void
    {
        $this->seedUser();
        $this->seedIdentity();
        $session = $this->seedSession();

        $this->unlink->execute($this->request(self::PASSWORD));

        self::assertSame([], $this->externalIdentities->findByUserId(UserId::fromString(self::USER_ID)));
        self::assertTrue($session->isRevoked());
        self::assertSame(
            [
                'users.findById',
                'credentials.findByUserId',
                'hasher.verify',
                'transaction.begin',
                'sessions.revokeAllForUser',
                'transaction.commit',
            ],
            $this->log->entries(),
        );
    }

    public function testRejectsWrongPassword(): void
    {
        $this->seedUser();
        $this->seedIdentity();
        $session = $this->seedSession();

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->unlink->execute($this->request('wrong password'));
        } finally {
            self::assertCount(1, $this->externalIdentities->findByUserId(UserId::fromString(self::USER_ID)));
            self::assertFalse($session->isRevoked());
        }
    }

    public function testRejectsAccountWithoutLocalPassword(): void
    {
        $this->seedUser(withCredential: false);

        $this->expectException(LocalPasswordRequiredException::class);

        $this->unlink->execute($this->request(self::PASSWORD));
    }

    public function testRejectsProviderThatIsNotLinked(): void
    {
        $this->seedUser();

        $this->expectException(ExternalIdentityNotFoundException::class);

        $this->unlink->execute($this->request(self::PASSWORD));
    }

    public function testRejectsUnknownUser(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->unlink->execute($this->request(self::PASSWORD));
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->seedUser();
        $user->disable($this->clock->now());

        $this->expectException(UserCannotAuthenticateException::class);

        $this->unlink->execute($this->request(self::PASSWORD));
    }

    private function request(string $password): UnlinkExternalIdentityRequest
    {
        return new UnlinkExternalIdentityRequest(self::USER_ID, TestProvider::PROVIDER_ID, $password);
    }

    private function seedUser(bool $withCredential = true): User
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
                HashedPassword::fromString('fake$' . self::PASSWORD),
                $this->clock->now(),
            ));
        }

        $this->log->clear();

        return $user;
    }

    private function seedIdentity(): void
    {
        $this->externalIdentities->add(ExternalIdentity::link(
            UserId::fromString(self::USER_ID),
            TestProvider::providerId(),
            ExternalSubject::fromString('1092837465'),
            $this->clock->now(),
        ));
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
        $this->log->clear();

        return $session;
    }
}
