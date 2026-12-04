<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use PhpAuth\Core\Application\ChangePassword\ChangePassword;
use PhpAuth\Core\Application\HasLocalPassword\HasLocalPassword;
use PhpAuth\Core\Application\Login\LoginUser;
use PhpAuth\Core\Application\Logout\LogoutUser;
use PhpAuth\Core\Application\Register\RegisterUser;
use PhpAuth\Core\Application\ValidateSession\ValidateSession;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\NativePasswordHasher;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Example\NativePhp\Security\CsrfGuard;
use PhpAuth\Example\NativePhp\Security\CsrfToken;
use PhpAuth\Example\NativePhp\Security\FileRateLimiter;
use PhpAuth\Oidc\Application\BeginExternalIdentityLink\BeginExternalIdentityLink;
use PhpAuth\Oidc\Application\BeginPasswordSetup\BeginPasswordSetup;
use PhpAuth\Oidc\Application\CompleteOidcLogin\CompleteOidcLogin;
use PhpAuth\Oidc\Application\LinkExternalIdentity\LinkExternalIdentity;
use PhpAuth\Oidc\Application\ListExternalIdentities\ListExternalIdentities;
use PhpAuth\Oidc\Application\SetLocalPassword\SetLocalPassword;
use PhpAuth\Oidc\Application\StartOidcLogin\StartOidcLogin;
use PhpAuth\Oidc\Application\UnlinkExternalIdentity\UnlinkExternalIdentity;
use PhpAuth\Oidc\Application\VerifyPasswordSetup\VerifyPasswordSetup;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\JwksProvider;
use PhpAuth\Oidc\Token\TokenEndpointClient;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoExternalIdentityRepository;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoTransactionManager;
use PhpAuth\Persistence\Pdo\PdoUserRepository;

/**
 * Manual wiring of the application: no framework, no container library.
 */
final class Container
{
    public readonly SystemClock $clock;

    public readonly CsrfGuard $csrfGuard;

    public readonly PageFactory $pages;

    public readonly FileRateLimiter $loginLimiter;

    public readonly FileRateLimiter $registerLimiter;

    public readonly ValidateSession $validateSession;

    public readonly RegisterUser $registerUser;

    public readonly LoginUser $loginUser;

    public readonly LogoutUser $logoutUser;

    public readonly ChangePassword $changePassword;

    public readonly SignedAuthorizationState $oidcStateSigner;

    public readonly StartOidcLogin $startOidcLogin;

    public readonly CompleteOidcLogin $completeOidcLogin;

    public readonly BeginExternalIdentityLink $beginExternalIdentityLink;

    public readonly LinkExternalIdentity $linkExternalIdentity;

    public readonly UnlinkExternalIdentity $unlinkExternalIdentity;

    public readonly ListExternalIdentities $listExternalIdentities;

    public readonly HasLocalPassword $hasLocalPassword;

    public readonly BeginPasswordSetup $beginPasswordSetup;

    public readonly VerifyPasswordSetup $verifyPasswordSetup;

    public readonly SetLocalPassword $setLocalPassword;

    public function __construct(public readonly Config $config)
    {
        $pdo = PdoConnectionFactory::create($config->dsn, $config->dbUsername, $config->dbPassword);
        $this->clock = new SystemClock();
        $users = new PdoUserRepository($pdo);
        $credentials = new PdoCredentialRepository($pdo);
        $sessions = new PdoSessionRepository($pdo);
        $externalIdentities = new PdoExternalIdentityRepository($pdo);
        $transactions = new PdoTransactionManager($pdo);
        $hasher = new NativePasswordHasher();
        $ids = new UuidV7Generator($this->clock);
        $tokens = new RandomSessionTokenGenerator();
        $policy = SessionExpirationPolicy::create($config->absoluteLifetimeSeconds, $config->idleTimeoutSeconds);

        $this->csrfGuard = new CsrfGuard(new CsrfToken(), $config->csrfCookieName);
        $this->pages = new PageFactory(new View($config->templatesDirectory), $this->csrfGuard);

        $this->loginLimiter = new FileRateLimiter(
            $config->rateLimitDirectory,
            $config->loginAttemptsPerIp,
            $config->rateLimitWindowSeconds,
            $this->clock,
        );
        $this->registerLimiter = new FileRateLimiter(
            $config->rateLimitDirectory,
            $config->registerAttemptsPerIp,
            $config->rateLimitWindowSeconds,
            $this->clock,
        );

        $this->validateSession = new ValidateSession($users, $sessions, $this->clock, $policy);
        $this->registerUser = new RegisterUser(
            $users,
            $credentials,
            $hasher,
            $ids,
            $this->clock,
            $transactions,
            $this->registerLimiter,
        );
        $this->loginUser = new LoginUser(
            $users,
            $credentials,
            $sessions,
            $hasher,
            $tokens,
            $ids,
            $this->clock,
            $policy,
            $this->loginLimiter,
        );
        $this->logoutUser = new LogoutUser($sessions, $this->clock);
        $this->changePassword = new ChangePassword(
            $users,
            $credentials,
            $sessions,
            $hasher,
            $this->clock,
            $transactions,
        );

        $httpClient = new GuzzleClient(['timeout' => 10, 'http_errors' => false]);
        $psr17 = new HttpFactory();
        $providers = new ProviderRegistry($config->oidcProviders);
        $discovery = new DiscoveryClient($httpClient, $psr17);
        $tokenEndpoint = new TokenEndpointClient($httpClient, $psr17, $psr17);
        $idTokenValidator = new IdTokenValidator(new JwksProvider($httpClient, $psr17), $this->clock);

        $this->oidcStateSigner = new SignedAuthorizationState($config->oidcStateSecret);
        $this->startOidcLogin = new StartOidcLogin($providers, $discovery, $this->oidcStateSigner, $this->clock);
        $this->completeOidcLogin = new CompleteOidcLogin(
            $providers,
            $discovery,
            $this->oidcStateSigner,
            $tokenEndpoint,
            $idTokenValidator,
            $users,
            $externalIdentities,
            $sessions,
            $tokens,
            $ids,
            $this->clock,
            $policy,
            $transactions,
        );
        $this->beginExternalIdentityLink = new BeginExternalIdentityLink(
            $users,
            $credentials,
            $hasher,
            $this->startOidcLogin,
        );
        $this->linkExternalIdentity = new LinkExternalIdentity(
            $providers,
            $discovery,
            $this->oidcStateSigner,
            $tokenEndpoint,
            $idTokenValidator,
            $externalIdentities,
            $this->clock,
        );
        $this->unlinkExternalIdentity = new UnlinkExternalIdentity(
            $users,
            $credentials,
            $externalIdentities,
            $sessions,
            $hasher,
            $this->clock,
            $transactions,
        );
        $this->listExternalIdentities = new ListExternalIdentities($externalIdentities);
        $this->hasLocalPassword = new HasLocalPassword($credentials);

        $proofs = new SignedPasswordSetupProof($config->oidcStateSecret);
        $this->beginPasswordSetup = new BeginPasswordSetup(
            $users,
            $credentials,
            $externalIdentities,
            $this->startOidcLogin,
        );
        $this->verifyPasswordSetup = new VerifyPasswordSetup(
            $providers,
            $discovery,
            $this->oidcStateSigner,
            $tokenEndpoint,
            $idTokenValidator,
            $users,
            $externalIdentities,
            $proofs,
            $this->clock,
        );
        $this->setLocalPassword = new SetLocalPassword(
            $proofs,
            $users,
            $credentials,
            $hasher,
            $ids,
            $this->clock,
            $transactions,
        );
    }
}
