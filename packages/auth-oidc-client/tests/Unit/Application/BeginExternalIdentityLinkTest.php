<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Application\Exception\InvalidCredentialsException;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Domain\Credentials\PlainPassword;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Tests\Support\FakePasswordHasher;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLink;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLinkRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Exception\LocalPasswordRequiredException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BeginExternalIdentityLink::class)]
final class BeginExternalIdentityLinkTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string PASSWORD = 'correct horse battery staple';

    private OperationLog $log;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private FakePasswordHasher $hasher;

    private FrozenClock $clock;

    private SignedAuthorizationState $signer;

    private BeginExternalIdentityLink $beginLink;

    protected function setUp(): void
    {
        $http = new FakeHttpClient();
        $http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());

        $this->log = new OperationLog();
        $this->users = new InMemoryUserRepository($this->log);
        $this->credentials = new InMemoryCredentialRepository($this->log);
        $this->hasher = new FakePasswordHasher($this->log);
        $this->clock = new FrozenClock(TestProvider::now());
        $this->signer = new SignedAuthorizationState(str_repeat('s', 32));
        $this->beginLink = new BeginExternalIdentityLink(
            $this->users,
            $this->credentials,
            $this->hasher,
            new StartOidcLogin(
                new ProviderRegistry([TestProvider::provider()]),
                new DiscoveryClient($http, new Psr17Factory()),
                $this->signer,
                $this->clock,
            ),
        );
    }

    public function testStartsAFlowThatCarriesTheUser(): void
    {
        $this->seedUser();

        $result = $this->beginLink->execute($this->request(self::PASSWORD));

        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        self::assertSame(FlowPurpose::Link, $state->purpose);
        self::assertNotNull($state->accountUserId);
        self::assertTrue($state->accountUserId->equals(UserId::fromString(self::USER_ID)));
        self::assertStringStartsWith(TestProvider::AUTHORIZATION_ENDPOINT, $result->authorizationUrl);
    }

    public function testRejectsWrongPassword(): void
    {
        $this->seedUser();

        $this->expectException(InvalidCredentialsException::class);

        $this->beginLink->execute($this->request('wrong password'));
    }

    public function testRejectsOversizedPasswordWithoutVerifyingIt(): void
    {
        $this->seedUser();
        $this->log->clear();

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->beginLink->execute($this->request(str_repeat('a', PlainPassword::MAX_LENGTH + 1)));
        } finally {
            self::assertSame(['users.findById', 'credentials.findByUserId'], $this->log->entries());
        }
    }

    public function testRejectsAccountWithoutLocalPassword(): void
    {
        $this->seedUser(withCredential: false);

        $this->expectException(LocalPasswordRequiredException::class);

        $this->beginLink->execute($this->request(self::PASSWORD));
    }

    public function testRejectsUnknownUser(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->beginLink->execute($this->request(self::PASSWORD));
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->seedUser();
        $user->disable($this->clock->now());

        $this->expectException(UserCannotAuthenticateException::class);

        $this->beginLink->execute($this->request(self::PASSWORD));
    }

    private function request(string $password): BeginExternalIdentityLinkRequest
    {
        return new BeginExternalIdentityLinkRequest(self::USER_ID, TestProvider::PROVIDER_ID, $password);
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
}
