<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Exception\UnknownProviderException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\Pkce;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(StartOidcLogin::class)]
final class StartOidcLoginTest extends TestCase
{
    private FakeHttpClient $http;

    private FrozenClock $clock;

    private SignedAuthorizationState $signer;

    private StartOidcLogin $startOidcLogin;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->clock = new FrozenClock(TestProvider::now());
        $this->signer = new SignedAuthorizationState(str_repeat('s', 32));
        $this->startOidcLogin = new StartOidcLogin(
            new ProviderRegistry([TestProvider::provider()]),
            new DiscoveryClient($this->http, new Psr17Factory()),
            $this->signer,
            $this->clock,
        );
    }

    public function testBuildsTheAuthorizationUrl(): void
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(TestProvider::PROVIDER_ID));
        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        self::assertStringStartsWith(TestProvider::AUTHORIZATION_ENDPOINT . '?', $result->authorizationUrl);

        $query = [];
        parse_str((string) parse_url($result->authorizationUrl, PHP_URL_QUERY), $query);

        self::assertSame('code', $query['response_type']);
        self::assertSame(TestProvider::CLIENT_ID, $query['client_id']);
        self::assertSame(TestProvider::REDIRECT_URI, $query['redirect_uri']);
        self::assertSame('openid email profile', $query['scope']);
        self::assertSame($state->state, $query['state']);
        self::assertSame($state->nonce, $query['nonce']);
        self::assertSame(Pkce::challenge($state->codeVerifier), $query['code_challenge']);
        self::assertSame('S256', $query['code_challenge_method']);
        self::assertStringNotContainsString(TestProvider::CLIENT_SECRET, $result->authorizationUrl);
    }

    public function testTheStateExpiresAfterTheConfiguredTtl(): void
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(TestProvider::PROVIDER_ID));

        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        self::assertSame(600, $state->expiresAt->getTimestamp() - $state->issuedAt->getTimestamp());
    }

    public function testRejectsUnknownProvider(): void
    {
        $this->expectException(UnknownProviderException::class);

        $this->startOidcLogin->execute(new StartOidcLoginRequest('google'));
    }

    public function testKeepsTheProviderInTheState(): void
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(TestProvider::PROVIDER_ID));

        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        self::assertTrue($state->providerId->equals(ProviderId::fromString(TestProvider::PROVIDER_ID)));
    }
}
