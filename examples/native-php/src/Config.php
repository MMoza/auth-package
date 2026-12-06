<?php

declare(strict_types=1);

namespace PhpAuth\Example\NativePhp;

use PhpAuth\Oidc\Provider\OidcProvider;
use RuntimeException;

final readonly class Config
{
    /**
     * @param list<OidcProvider> $oidcProviders
     */
    public function __construct(
        public string $dsn,
        public string $dbUsername,
        public string $dbPassword,
        public string $sessionCookieName,
        public string $csrfCookieName,
        public int $loginAttemptsPerIp,
        public int $registerAttemptsPerIp,
        public int $rateLimitWindowSeconds,
        public string $rateLimitDirectory,
        public int $absoluteLifetimeSeconds,
        public int $idleTimeoutSeconds,
        public string $templatesDirectory,
        public string $oidcStateCookieName,
        public string $oidcStateSecret,
        public array $oidcProviders,
        public int $passwordResetAttemptsPerIp,
        public int $emailVerificationAttemptsPerIp,
        public string $mailDirectory,
        public string $appBaseUrl,
        public int $emailVerificationTokenLifetimeSeconds,
        public int $pendingRegistrationRetentionSeconds,
    ) {
    }

    public static function load(string $file): self
    {
        $config = require $file;

        if (!$config instanceof self) {
            throw new RuntimeException(sprintf('The configuration file "%s" must return a Config instance.', $file));
        }

        return $config;
    }
}
