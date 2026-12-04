<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use PhpAuth\Core\Application\ChangePassword\ChangePassword;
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
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoTransactionManager;
use PhpAuth\Persistence\Pdo\PdoUserRepository;

/**
 * Manual wiring of the application: no framework, no container library.
 */
final class Container
{
    public readonly CsrfGuard $csrfGuard;

    public readonly PageFactory $pages;

    public readonly FileRateLimiter $loginLimiter;

    public readonly FileRateLimiter $registerLimiter;

    public readonly ValidateSession $validateSession;

    public readonly RegisterUser $registerUser;

    public readonly LoginUser $loginUser;

    public readonly LogoutUser $logoutUser;

    public readonly ChangePassword $changePassword;

    public function __construct(public readonly Config $config)
    {
        $pdo = PdoConnectionFactory::create($config->dsn, $config->dbUsername, $config->dbPassword);
        $clock = new SystemClock();
        $users = new PdoUserRepository($pdo);
        $credentials = new PdoCredentialRepository($pdo);
        $sessions = new PdoSessionRepository($pdo);
        $transactions = new PdoTransactionManager($pdo);
        $hasher = new NativePasswordHasher();
        $ids = new UuidV7Generator($clock);
        $tokens = new RandomSessionTokenGenerator();
        $policy = SessionExpirationPolicy::create($config->absoluteLifetimeSeconds, $config->idleTimeoutSeconds);

        $this->csrfGuard = new CsrfGuard(new CsrfToken(), $config->csrfCookieName);
        $this->pages = new PageFactory(new View($config->templatesDirectory), $this->csrfGuard);

        $this->loginLimiter = new FileRateLimiter(
            $config->rateLimitDirectory,
            $config->loginAttemptsPerIp,
            $config->rateLimitWindowSeconds,
            $clock,
        );
        $this->registerLimiter = new FileRateLimiter(
            $config->rateLimitDirectory,
            $config->registerAttemptsPerIp,
            $config->rateLimitWindowSeconds,
            $clock,
        );

        $this->validateSession = new ValidateSession($users, $sessions, $clock, $policy);
        $this->registerUser = new RegisterUser(
            $users,
            $credentials,
            $hasher,
            $ids,
            $clock,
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
            $clock,
            $policy,
            $this->loginLimiter,
        );
        $this->logoutUser = new LogoutUser($sessions, $clock);
        $this->changePassword = new ChangePassword(
            $users,
            $credentials,
            $sessions,
            $hasher,
            $clock,
            $transactions,
        );
    }
}
