<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use Nyholm\Psr7\Factory\Psr17Factory;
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
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\BeginPasswordSetup\BeginPasswordSetup;
use PhpAuth\Oidc\Application\BeginPasswordSetup\BeginPasswordSetupRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\PasswordAlreadySetException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BeginPasswordSetup::class)]
final class BeginPasswordSetupTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string CREDENTIAL_ID = '0193a5f0-0000-7000-8000-000000000002';

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private FrozenClock $clock;

    private SignedAuthorizationState $signer;

    private BeginPasswordSetup $beginPasswordSetup;

    protected function setUp(): void
    {
        $http = new FakeHttpClient();
        $http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());

        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->credentials = new InMemoryCredentialRepository(new OperationLog());
        $this->externalIdentities = new InMemoryExternalIdentityRepository();
        $this->clock = new FrozenClock(TestProvider::now());
        $this->signer = new SignedAuthorizationState(str_repeat('s', 32));
        $this->beginPasswordSetup = new BeginPasswordSetup(
            $this->users,
            $this->credentials,
            $this->externalIdentities,
            new StartOidcLogin(
                new ProviderRegistry([TestProvider::provider()]),
                new DiscoveryClient($http, new Psr17Factory()),
                $this->signer,
                $this->clock,
            ),
        );
    }

    public function testStartsAFlowThatAsksTheProviderToAuthenticateAgain(): void
    {
        $this->seedAccount();

        $result = $this->beginPasswordSetup->execute($this->request());

        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        self::assertSame(FlowPurpose::SetPassword, $state->purpose);
        self::assertNotNull($state->accountUserId);
        self::assertTrue($state->accountUserId->equals(UserId::fromString(self::USER_ID)));

        $query = [];
        parse_str((string) parse_url($result->authorizationUrl, PHP_URL_QUERY), $query);

        self::assertSame('0', $query['max_age']);
        self::assertSame('login', $query['prompt']);
        self::assertSame('S256', $query['code_challenge_method']);
    }

    public function testRejectsAnAccountThatAlreadyHasAPassword(): void
    {
        $this->seedAccount();
        $this->credentials->add(Credential::create(
            CredentialId::fromString(self::CREDENTIAL_ID),
            UserId::fromString(self::USER_ID),
            HashedPassword::fromString('fake$correct horse battery staple'),
            $this->clock->now(),
        ));

        $this->expectException(PasswordAlreadySetException::class);

        $this->beginPasswordSetup->execute($this->request());
    }

    public function testRejectsAProviderThatIsNotLinked(): void
    {
        $this->seedAccount(linked: false);

        $this->expectException(ExternalIdentityNotFoundException::class);

        $this->beginPasswordSetup->execute($this->request());
    }

    public function testRejectsUnknownUser(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->beginPasswordSetup->execute($this->request());
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->seedAccount();
        $user->disable($this->clock->now());

        $this->expectException(UserCannotAuthenticateException::class);

        $this->beginPasswordSetup->execute($this->request());
    }

    private function request(): BeginPasswordSetupRequest
    {
        return new BeginPasswordSetupRequest(self::USER_ID, TestProvider::PROVIDER_ID);
    }

    private function seedAccount(bool $linked = true): User
    {
        $user = User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString('user@example.com'),
            $this->clock->now(),
        );
        $this->users->add($user);

        if ($linked) {
            $this->externalIdentities->add(ExternalIdentity::link(
                $user->id(),
                TestProvider::providerId(),
                ExternalSubject::fromString('1092837465'),
                $this->clock->now(),
            ));
        }

        return $user;
    }
}
