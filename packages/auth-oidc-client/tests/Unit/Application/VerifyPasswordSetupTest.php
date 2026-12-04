<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Application\Exception\UserNotFoundException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Application\VerifyPasswordSetup\VerifyPasswordSetup;
use PhpAuth\Oidc\Application\VerifyPasswordSetup\VerifyPasswordSetupRequest;
use PhpAuth\Oidc\Exception\ExternalIdentityNotFoundException;
use PhpAuth\Oidc\Exception\FreshAuthenticationRequiredException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\AuthorizationState;
use PhpAuth\Oidc\Security\FlowPurpose;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\SigningKey;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\JwksProvider;
use PhpAuth\Oidc\Token\TokenEndpointClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(VerifyPasswordSetup::class)]
final class VerifyPasswordSetupTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SUBJECT = '1092837465';

    private FakeHttpClient $http;

    private FrozenClock $clock;

    private SignedAuthorizationState $signer;

    private SignedPasswordSetupProof $proofs;

    private InMemoryUserRepository $users;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private StartOidcLogin $startOidcLogin;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->http->respondWithJson(TestProvider::JWKS_URI, 200, SigningKey::shared()->jwks());

        $this->clock = new FrozenClock(TestProvider::now());
        $this->signer = new SignedAuthorizationState(str_repeat('s', 32));
        $this->proofs = new SignedPasswordSetupProof(str_repeat('s', 32));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->externalIdentities = new InMemoryExternalIdentityRepository();
        $this->startOidcLogin = new StartOidcLogin(
            new ProviderRegistry([TestProvider::provider()]),
            new DiscoveryClient($this->http, new Psr17Factory()),
            $this->signer,
            $this->clock,
        );
    }

    public function testIssuesAProofForTheAccount(): void
    {
        $this->seedAccount();

        $proof = $this->verify($this->request($this->startFlow(), TestProvider::claims()));

        $this->proofs->verify($proof, UserId::fromString(self::USER_ID), $this->clock->now());

        self::assertNotSame('', $proof);
    }

    public function testRejectsAFlowOfAnotherPurpose(): void
    {
        $this->seedAccount();
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(TestProvider::PROVIDER_ID));
        $state = $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now());

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->verify(new VerifyPasswordSetupRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $state->state,
            $result->stateCookieValue,
            self::USER_ID,
        ));
    }

    public function testRejectsAFlowOfAnotherUser(): void
    {
        $this->seedAccount();
        $flow = $this->startFlow();

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->verify(new VerifyPasswordSetupRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
            self::OTHER_USER_ID,
        ));
    }

    public function testRejectsStateThatDoesNotMatchTheCallback(): void
    {
        $this->seedAccount();
        $flow = $this->startFlow();

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->verify(new VerifyPasswordSetupRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            'another-state',
            $flow['cookie'],
            self::USER_ID,
        ));
    }

    public function testRejectsAnIdentityThatIsNotLinkedToTheAccount(): void
    {
        $this->seedAccount(linked: false);

        $this->expectException(ExternalIdentityNotFoundException::class);

        $this->verify($this->request($this->startFlow(), TestProvider::claims()));
    }

    public function testRejectsAnAuthenticationThatIsTooOld(): void
    {
        $this->seedAccount();
        $claims = TestProvider::claims(['auth_time' => TestProvider::now()->getTimestamp() - 3600]);

        $this->expectException(FreshAuthenticationRequiredException::class);

        $this->verify($this->request($this->startFlow(), $claims));
    }

    public function testAcceptsAnAuthenticationInsideTheWindow(): void
    {
        $this->seedAccount();
        $claims = TestProvider::claims(['auth_time' => TestProvider::now()->getTimestamp() - 60]);

        $proof = $this->verify($this->request($this->startFlow(), $claims));

        $this->proofs->verify($proof, UserId::fromString(self::USER_ID), $this->clock->now());

        self::assertNotSame('', $proof);
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->seedAccount();
        $user->disable($this->clock->now());

        $this->expectException(UserCannotAuthenticateException::class);

        $this->verify($this->request($this->startFlow(), TestProvider::claims()));
    }

    public function testRejectsUnknownUser(): void
    {
        $this->externalIdentities->add(ExternalIdentity::link(
            UserId::fromString(self::USER_ID),
            TestProvider::providerId(),
            ExternalSubject::fromString(self::SUBJECT),
            $this->clock->now(),
        ));
        $flow = $this->startFlow();
        $this->respondWithTokens($flow, TestProvider::claims());

        $this->expectException(UserNotFoundException::class);

        $this->verify(new VerifyPasswordSetupRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
            self::USER_ID,
        ));
    }

    private function verify(VerifyPasswordSetupRequest $request): string
    {
        $psr17 = new Psr17Factory();

        return (new VerifyPasswordSetup(
            new ProviderRegistry([TestProvider::provider()]),
            new DiscoveryClient($this->http, $psr17),
            $this->signer,
            new TokenEndpointClient($this->http, $psr17, $psr17),
            new IdTokenValidator(new JwksProvider($this->http, $psr17), $this->clock),
            $this->users,
            $this->externalIdentities,
            $this->proofs,
            $this->clock,
        ))->execute($request);
    }

    /**
     * @return array{state: AuthorizationState, cookie: string}
     */
    private function startFlow(): array
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            FlowPurpose::SetPassword,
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
    private function request(array $flow, array $claims): VerifyPasswordSetupRequest
    {
        $this->respondWithTokens($flow, $claims);

        return new VerifyPasswordSetupRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
            self::USER_ID,
        );
    }

    /**
     * @param array{state: AuthorizationState, cookie: string} $flow
     * @param array<string, mixed> $claims
     */
    private function respondWithTokens(array $flow, array $claims): void
    {
        $claims['nonce'] = $flow['state']->nonce;

        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'id_token' => SigningKey::shared()->sign($claims),
            'token_type' => 'Bearer',
        ]);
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
                ExternalSubject::fromString(self::SUBJECT),
                $this->clock->now(),
            ));
        }

        return $user;
    }
}
