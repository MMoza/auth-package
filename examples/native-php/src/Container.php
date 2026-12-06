<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use PhpAuth\Core\Auth;
use PhpAuth\Core\AuthRateLimiters;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Example\NativePhp\Notification\FileEmailVerificationSender;
use PhpAuth\Example\NativePhp\Notification\FilePasswordResetSender;
use PhpAuth\Example\NativePhp\Security\CsrfGuard;
use PhpAuth\Example\NativePhp\Security\CsrfToken;
use PhpAuth\Example\NativePhp\Security\FileRateLimiter;
use PhpAuth\Oidc\OidcClient;
use PhpAuth\Oidc\OidcClientFactory;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;

/**
 * Wiring of the application: two facades and the pieces that belong to the
 * application itself, such as cookies, CSRF and rate limiting by IP.
 */
final class Container
{
    public readonly Auth $auth;

    public readonly OidcClient $oidc;

    public readonly CsrfGuard $csrfGuard;

    public readonly PageFactory $pages;

    public readonly FileRateLimiter $loginLimiter;

    public readonly FileRateLimiter $registerLimiter;

    public readonly FileRateLimiter $passwordResetLimiter;

    public readonly FileRateLimiter $emailVerificationLimiter;

    public function __construct(public readonly Config $config)
    {
        $clock = new SystemClock();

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
        $this->passwordResetLimiter = new FileRateLimiter(
            $config->rateLimitDirectory,
            $config->passwordResetAttemptsPerIp,
            $config->rateLimitWindowSeconds,
            $clock,
        );
        $this->emailVerificationLimiter = new FileRateLimiter(
            $config->rateLimitDirectory,
            $config->emailVerificationAttemptsPerIp,
            $config->rateLimitWindowSeconds,
            $clock,
        );

        $this->auth = PdoAuthFactory::create(
            pdo: PdoConnectionFactory::create($config->dsn, $config->dbUsername, $config->dbPassword),
            sessionPolicy: SessionExpirationPolicy::create(
                $config->absoluteLifetimeSeconds,
                $config->idleTimeoutSeconds,
            ),
            rateLimiters: new AuthRateLimiters(
                login: $this->loginLimiter,
                register: $this->registerLimiter,
                passwordReset: $this->passwordResetLimiter,
                registration: $this->emailVerificationLimiter,
            ),
            passwordResetSender: new FilePasswordResetSender(
                $config->mailDirectory,
                $config->appBaseUrl,
            ),
            emailVerificationSender: new FileEmailVerificationSender(
                $config->mailDirectory,
                $config->appBaseUrl,
            ),
            emailVerificationPolicy: EmailVerificationPolicy::create(
                $config->emailVerificationTokenLifetimeSeconds,
            ),
            pendingRegistrationPolicy: PendingRegistrationPolicy::create(
                $config->pendingRegistrationRetentionSeconds,
            ),
            clock: $clock,
        );

        $psr17 = new HttpFactory();
        $this->oidc = OidcClientFactory::create(
            auth: $this->auth,
            httpClient: new GuzzleClient(['timeout' => 10, 'http_errors' => false]),
            requestFactory: $psr17,
            streamFactory: $psr17,
            stateSecret: $config->oidcStateSecret,
            providers: $config->oidcProviders,
        );

        $this->csrfGuard = new CsrfGuard(new CsrfToken(), $config->csrfCookieName);
        $this->pages = new PageFactory(new View($config->templatesDirectory), $this->csrfGuard);
    }
}
