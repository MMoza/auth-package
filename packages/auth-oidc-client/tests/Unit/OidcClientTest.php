<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Auth;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\NativePasswordHasher;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryCredentialRepository;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemoryPasswordResetRequestRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\CompleteOidcLogin\Authenticated;
use PhpAuth\Oidc\OidcClient;
use PhpAuth\Oidc\OidcClientFactory;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\SigningKey;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OidcClient::class)]
#[CoversClass(OidcClientFactory::class)]
final class OidcClientTest extends TestCase
{
    private const string SECRET = 'a-state-secret-with-at-least-32-bytes';

    private FakeHttpClient $http;

    private FrozenClock $clock;

    private InMemoryUserRepository $users;

    private InMemoryCredentialRepository $credentials;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private OidcClient $oidc;

    private SignedAuthorizationState $signer;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->http->respondWithJson(TestProvider::JWKS_URI, 200, SigningKey::shared()->jwks());

        $this->clock = new FrozenClock(TestProvider::now());
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->credentials = new InMemoryCredentialRepository(new OperationLog());
        $this->externalIdentities = new InMemoryExternalIdentityRepository();
        $this->signer = new SignedAuthorizationState(self::SECRET);

        $auth = new Auth(
            users: $this->users,
            credentials: $this->credentials,
            sessions: new InMemorySessionRepository(new OperationLog()),
            externalIdentities: $this->externalIdentities,
            passwordResetRequests: new InMemoryPasswordResetRequestRepository(),
            transactions: new InMemoryTransactionManager(new OperationLog()),
            clock: $this->clock,
            passwordHasher: new NativePasswordHasher(),
            idGenerator: new UuidV7Generator($this->clock),
            tokenGenerator: new RandomSessionTokenGenerator(),
            sessionPolicy: SessionExpirationPolicy::default(),
            passwordResetPolicy: PasswordResetPolicy::default(),
        );

        $psr17 = new Psr17Factory();
        $this->oidc = OidcClientFactory::create(
            auth: $auth,
            httpClient: $this->http,
            requestFactory: $psr17,
            streamFactory: $psr17,
            stateSecret: self::SECRET,
            providers: [TestProvider::provider()],
        );
    }

    public function testStartsAndCompletesAFederatedLogin(): void
    {
        $started = $this->oidc->startLogin(TestProvider::PROVIDER_ID);

        self::assertStringStartsWith(TestProvider::AUTHORIZATION_ENDPOINT, $started->authorizationUrl);
        self::assertSame(FlowPurpose::Authenticate, $this->oidc->purposeOf($started->stateCookieValue, TestProvider::PROVIDER_ID));

        $state = $this->signer->decode($started->stateCookieValue, TestProvider::providerId(), $this->clock->now());
        $this->respondWithTokens($state->nonce);

        $result = $this->oidc->completeLogin(
            TestProvider::PROVIDER_ID,
            'the-code',
            $state->state,
            $started->stateCookieValue,
        );

        self::assertInstanceOf(Authenticated::class, $result);
        self::assertCount(1, $this->users->all());
        self::assertCount(1, $this->externalIdentities->all());
    }

    public function testSetsALocalPasswordAfterAFreshProviderAuthentication(): void
    {
        $started = $this->oidc->startLogin(TestProvider::PROVIDER_ID);
        $state = $this->signer->decode($started->stateCookieValue, TestProvider::providerId(), $this->clock->now());
        $this->respondWithTokens($state->nonce);
        $authenticated = $this->oidc->completeLogin(
            TestProvider::PROVIDER_ID,
            'the-code',
            $state->state,
            $started->stateCookieValue,
        );
        self::assertInstanceOf(Authenticated::class, $authenticated);
        $userId = $authenticated->userId->toString();

        $setup = $this->oidc->beginPasswordSetup($userId, TestProvider::PROVIDER_ID);
        self::assertSame(FlowPurpose::SetPassword, $this->oidc->purposeOf($setup->stateCookieValue, TestProvider::PROVIDER_ID));

        $setupState = $this->signer->decode($setup->stateCookieValue, TestProvider::providerId(), $this->clock->now());
        $this->respondWithTokens($setupState->nonce, ['auth_time' => $this->clock->now()->getTimestamp()]);
        $proof = $this->oidc->verifyPasswordSetup(
            TestProvider::PROVIDER_ID,
            'the-code',
            $setupState->state,
            $setup->stateCookieValue,
            $userId,
        );

        $this->oidc->setLocalPassword($userId, $proof, 'another correct horse battery');

        self::assertCount(1, $this->credentials->all());
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function respondWithTokens(string $nonce, array $overrides = []): void
    {
        $claims = TestProvider::claims(['nonce' => $nonce] + $overrides);

        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'id_token' => SigningKey::shared()->sign($claims),
            'token_type' => 'Bearer',
        ]);
    }
}
