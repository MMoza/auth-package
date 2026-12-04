<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Oidc\Application\LinkExternalIdentity\LinkExternalIdentity;
use PhpAuth\Oidc\Application\LinkExternalIdentity\LinkExternalIdentityRequest;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Exception\ExternalIdentityAlreadyLinkedException;
use PhpAuth\Oidc\Exception\IdTokenValidationException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\AuthorizationState;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\SigningKey;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\JwksProvider;
use PhpAuth\Oidc\Token\TokenEndpointClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LinkExternalIdentity::class)]
final class LinkExternalIdentityTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SUBJECT = '1092837465';

    private FakeHttpClient $http;

    private FrozenClock $clock;

    private SignedAuthorizationState $signer;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private LinkExternalIdentity $link;

    private StartOidcLogin $startOidcLogin;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->http->respondWithJson(TestProvider::JWKS_URI, 200, SigningKey::shared()->jwks());

        $psr17 = new Psr17Factory();
        $this->clock = new FrozenClock(TestProvider::now());
        $this->signer = new SignedAuthorizationState(str_repeat('s', 32));
        $this->externalIdentities = new InMemoryExternalIdentityRepository();

        $registry = new ProviderRegistry([TestProvider::provider()]);
        $this->startOidcLogin = new StartOidcLogin(
            $registry,
            new DiscoveryClient($this->http, $psr17),
            $this->signer,
            $this->clock,
        );
        $this->link = new LinkExternalIdentity(
            $registry,
            new DiscoveryClient($this->http, $psr17),
            $this->signer,
            new TokenEndpointClient($this->http, $psr17, $psr17),
            new IdTokenValidator(new JwksProvider($this->http, $psr17), $this->clock),
            $this->externalIdentities,
            $this->clock,
        );
    }

    public function testLinksTheIdentityToTheAuthenticatedUser(): void
    {
        $this->link->execute($this->request($this->startLinkingFlow(), TestProvider::claims()));

        $identity = $this->externalIdentities->findByProviderAndSubject(
            TestProvider::providerId(),
            ExternalSubject::fromString(self::SUBJECT),
        );

        self::assertNotNull($identity);
        self::assertTrue($identity->belongsTo(UserId::fromString(self::USER_ID)));
    }

    public function testAcceptsAnIdentityAlreadyLinkedToTheSameUser(): void
    {
        $this->externalIdentities->add(ExternalIdentity::link(
            UserId::fromString(self::USER_ID),
            TestProvider::providerId(),
            ExternalSubject::fromString(self::SUBJECT),
            $this->clock->now(),
        ));

        $this->link->execute($this->request($this->startLinkingFlow(), TestProvider::claims()));

        self::assertCount(1, $this->externalIdentities->all());
    }

    public function testRejectsAnIdentityLinkedToAnotherUser(): void
    {
        $this->externalIdentities->add(ExternalIdentity::link(
            UserId::fromString(self::OTHER_USER_ID),
            TestProvider::providerId(),
            ExternalSubject::fromString(self::SUBJECT),
            $this->clock->now(),
        ));

        $this->expectException(ExternalIdentityAlreadyLinkedException::class);

        $this->link->execute($this->request($this->startLinkingFlow(), TestProvider::claims()));
    }

    public function testRejectsAFlowThatIsNotALinkingFlow(): void
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(TestProvider::PROVIDER_ID));
        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->link->execute(new LinkExternalIdentityRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $state->state,
            $result->stateCookieValue,
            self::USER_ID,
        ));
    }

    public function testRejectsALinkingFlowOfAnotherUser(): void
    {
        $flow = $this->startLinkingFlow();

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->link->execute(new LinkExternalIdentityRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
            self::OTHER_USER_ID,
        ));
    }

    public function testRejectsStateThatDoesNotMatchTheCallback(): void
    {
        $flow = $this->startLinkingFlow();

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->link->execute(new LinkExternalIdentityRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            'another-state',
            $flow['cookie'],
            self::USER_ID,
        ));
    }

    public function testRejectsNonceThatDoesNotMatchTheRequest(): void
    {
        $flow = $this->startLinkingFlow();

        $this->expectException(IdTokenValidationException::class);

        $this->link->execute($this->request($flow, TestProvider::claims(), 'another-nonce'));
    }

    /**
     * @return array{state: AuthorizationState, cookie: string}
     */
    private function startLinkingFlow(): array
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            FlowPurpose::Link,
            self::USER_ID,
        ));

        return [
            'state' => $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now()),
            'cookie' => $result->stateCookieValue,
        ];
    }

    /**
     * @param array{state: AuthorizationState, cookie: string} $flow
     * @param array<string, mixed> $claims
     */
    private function request(array $flow, array $claims, ?string $nonce = null): LinkExternalIdentityRequest
    {
        $claims['nonce'] = $nonce ?? $flow['state']->nonce;

        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'id_token' => SigningKey::shared()->sign($claims),
            'token_type' => 'Bearer',
        ]);

        return new LinkExternalIdentityRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
            self::USER_ID,
        );
    }
}
