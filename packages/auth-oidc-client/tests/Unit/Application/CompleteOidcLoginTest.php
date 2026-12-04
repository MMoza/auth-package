<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Application;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Application\Exception\UserCannotAuthenticateException;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Core\Tests\Support\InMemoryExternalIdentityRepository;
use PhpAuth\Core\Tests\Support\InMemorySessionRepository;
use PhpAuth\Core\Tests\Support\InMemoryTransactionManager;
use PhpAuth\Core\Tests\Support\InMemoryUserRepository;
use PhpAuth\Core\Tests\Support\OperationLog;
use PhpAuth\Oidc\Application\CompleteOidcLogin\Authenticated;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLogin;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLoginRequest;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLoginResult;
use PhpAuth\Oidc\Application\CompleteOidcLogin\LinkingRequired;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLoginRequest;
use PhpAuth\Oidc\Exception\EmailNotVerifiedException;
use PhpAuth\Oidc\Exception\IdTokenValidationException;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\AuthorizationState;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\ConcurrentLinkRepository;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\SigningKey;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\JwksProvider;
use PhpAuth\Oidc\Token\TokenEndpointClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompleteOidcLogin::class)]
final class CompleteOidcLoginTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string SUBJECT = '1092837465';

    private FakeHttpClient $http;

    private FrozenClock $clock;

    private SignedAuthorizationState $signer;

    private InMemoryUserRepository $users;

    private InMemoryExternalIdentityRepository $externalIdentities;

    private InMemorySessionRepository $sessions;

    private StartOidcLogin $startOidcLogin;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->http->respondWithJson(TestProvider::JWKS_URI, 200, SigningKey::shared()->jwks());

        $this->clock = new FrozenClock(TestProvider::now());
        $this->signer = new SignedAuthorizationState(str_repeat('s', 32));
        $this->users = new InMemoryUserRepository(new OperationLog());
        $this->externalIdentities = new InMemoryExternalIdentityRepository();
        $this->sessions = new InMemorySessionRepository(new OperationLog());

        $this->startOidcLogin = new StartOidcLogin(
            new ProviderRegistry([TestProvider::provider()]),
            new DiscoveryClient($this->http, new Psr17Factory()),
            $this->signer,
            $this->clock,
        );
    }

    public function testAuthenticatesKnownIdentity(): void
    {
        $this->linkExistingUser();

        $result = $this->complete($this->request($this->startFlow(), TestProvider::claims()));

        self::assertInstanceOf(Authenticated::class, $result);
        self::assertTrue($result->userId->equals(UserId::fromString(self::USER_ID)));
        self::assertCount(1, $this->sessions->all());
        self::assertTrue($this->sessions->all()[0]->tokenHash()->equals(HashedSessionToken::fromToken($result->token)));
    }

    public function testProvisionsANewAccount(): void
    {
        $result = $this->complete($this->request($this->startFlow(), TestProvider::claims()));

        self::assertInstanceOf(Authenticated::class, $result);
        self::assertCount(1, $this->users->all());
        self::assertSame('user@example.com', $this->users->all()[0]->email()->toString());
        self::assertCount(1, $this->externalIdentities->all());
        self::assertTrue($this->externalIdentities->all()[0]->userId()->equals($result->userId));
        self::assertCount(1, $this->sessions->all());
    }

    public function testRequiresLinkingWhenTheEmailAlreadyExists(): void
    {
        $this->seedUser('user@example.com');

        $result = $this->complete($this->request($this->startFlow(), TestProvider::claims()));

        self::assertInstanceOf(LinkingRequired::class, $result);
        self::assertTrue($result->providerId->equals(TestProvider::providerId()));
        self::assertSame(self::SUBJECT, $result->subject->toString());
        self::assertSame('user@example.com', $result->email->toString());
        self::assertCount(0, $this->sessions->all());
        self::assertCount(0, $this->externalIdentities->all());
    }

    public function testRequiresLinkingWhenTheEmailIsTakenConcurrently(): void
    {
        $this->users->failNextAddWith(new DuplicateEmailException('The email address is already registered.'));

        $result = $this->complete($this->request($this->startFlow(), TestProvider::claims()));

        self::assertInstanceOf(LinkingRequired::class, $result);
        self::assertCount(0, $this->sessions->all());
    }

    public function testAuthenticatesWhenTheIdentityWasLinkedConcurrently(): void
    {
        $externalIdentities = new ConcurrentLinkRepository($this->externalIdentities);

        $result = $this->complete($this->request($this->startFlow(), TestProvider::claims()), $externalIdentities);

        self::assertInstanceOf(Authenticated::class, $result);
        self::assertCount(1, $this->sessions->all());
    }

    public function testRejectsUnverifiedEmail(): void
    {
        $this->expectException(EmailNotVerifiedException::class);

        $this->complete($this->request($this->startFlow(), TestProvider::claims(['email_verified' => false])));
    }

    public function testRejectsMissingEmail(): void
    {
        $claims = TestProvider::claims();
        unset($claims['email']);

        $this->expectException(EmailNotVerifiedException::class);

        $this->complete($this->request($this->startFlow(), $claims));
    }

    public function testRejectsDisabledUser(): void
    {
        $user = $this->linkExistingUser();
        $user->disable($this->clock->now());

        $this->expectException(UserCannotAuthenticateException::class);

        $this->complete($this->request($this->startFlow(), TestProvider::claims()));
    }

    public function testRejectsStateThatDoesNotMatchTheCallback(): void
    {
        $flow = $this->startFlow();

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->complete(new CompleteOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            'another-state',
            $flow['cookie'],
        ));
    }

    public function testRejectsForgedStateCookie(): void
    {
        $flow = $this->startFlow();

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->complete(new CompleteOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'] . 'x',
        ));
    }

    public function testRejectsStateOfAnotherProvider(): void
    {
        $state = AuthorizationState::create(ProviderId::fromString('google'), $this->clock->now(), 600);

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->complete(new CompleteOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $state->state,
            $this->signer->encode($state),
        ));
    }

    public function testRejectsExpiredState(): void
    {
        $flow = $this->startFlow();
        $this->clock->set($this->clock->now()->modify('+601 seconds'));

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->complete(new CompleteOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
        ));
    }

    public function testRejectsNonceThatDoesNotMatchTheRequest(): void
    {
        $flow = $this->startFlow();

        $this->expectException(IdTokenValidationException::class);

        $this->complete($this->request($flow, TestProvider::claims(), 'another-nonce'));
    }

    private function complete(
        CompleteOidcLoginRequest $request,
        ?ExternalIdentityRepositoryInterface $externalIdentities = null,
    ): CompleteOidcLoginResult {
        $psr17 = new Psr17Factory();

        return (new CompleteOidcLogin(
            new ProviderRegistry([TestProvider::provider()]),
            new DiscoveryClient($this->http, $psr17),
            $this->signer,
            new TokenEndpointClient($this->http, $psr17, $psr17),
            new IdTokenValidator(new JwksProvider($this->http, $psr17), $this->clock),
            $this->users,
            $externalIdentities ?? $this->externalIdentities,
            $this->sessions,
            new RandomSessionTokenGenerator(),
            new UuidV7Generator($this->clock),
            $this->clock,
            SessionExpirationPolicy::default(),
            new InMemoryTransactionManager(new OperationLog()),
        ))->execute($request);
    }

    /**
     * @return array{state: AuthorizationState, cookie: string}
     */
    private function startFlow(): array
    {
        $result = $this->startOidcLogin->execute(new StartOidcLoginRequest(TestProvider::PROVIDER_ID));

        return [
            'state' => $this->signer->decode($result->stateCookieValue, TestProvider::providerId(), $this->clock->now()),
            'cookie' => $result->stateCookieValue,
        ];
    }

    /**
     * @param array{state: AuthorizationState, cookie: string} $flow
     * @param array<string, mixed> $claims
     */
    private function request(array $flow, array $claims, ?string $nonce = null): CompleteOidcLoginRequest
    {
        $claims['nonce'] = $nonce ?? $flow['state']->nonce;

        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'id_token' => SigningKey::shared()->sign($claims),
            'token_type' => 'Bearer',
        ]);

        return new CompleteOidcLoginRequest(
            TestProvider::PROVIDER_ID,
            'the-code',
            $flow['state']->state,
            $flow['cookie'],
        );
    }

    private function seedUser(string $email): User
    {
        $user = User::register(
            UserId::fromString(self::USER_ID),
            Email::fromString($email),
            $this->clock->now(),
        );
        $this->users->add($user);

        return $user;
    }

    private function linkExistingUser(): User
    {
        $user = $this->seedUser('linked@example.com');
        $this->externalIdentities->add(ExternalIdentity::link(
            $user->id(),
            TestProvider::providerId(),
            ExternalSubject::fromString(self::SUBJECT),
            $this->clock->now(),
        ));

        return $user;
    }
}
