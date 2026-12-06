<?php

declare(strict_types=1);

use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Example\NativePhp\Config;
use PhpAuth\Oidc\Provider\OidcProvider;

$env = static function (string $name, string $default): string {
    $value = getenv($name);

    return $value === false || $value === '' ? $default : $value;
};

return new Config(
    dsn: $env('PHP_AUTH_DSN', 'mysql:host=127.0.0.1;port=3306;dbname=php_auth_example;charset=utf8mb4'),
    dbUsername: $env('PHP_AUTH_DB_USER', 'php_auth'),
    dbPassword: $env('PHP_AUTH_DB_PASSWORD', 'php_auth'),
    sessionCookieName: 'php_auth_session',
    csrfCookieName: 'php_auth_csrf',
    loginAttemptsPerIp: 10,
    registerAttemptsPerIp: 5,
    rateLimitWindowSeconds: 300,
    rateLimitDirectory: __DIR__ . '/../var/rate-limit',
    absoluteLifetimeSeconds: 43200,
    idleTimeoutSeconds: 1800,
    templatesDirectory: __DIR__ . '/../templates',
    oidcStateCookieName: 'php_auth_oidc_state',
    // Development value only. Replace it with a random secret of at least 32 bytes.
    oidcStateSecret: $env('PHP_AUTH_OIDC_STATE_SECRET', 'development-only-state-secret-32b'),
    oidcProviders: [
        new OidcProvider(
            id: ProviderId::fromString('keycloak'),
            issuer: $env('PHP_AUTH_OIDC_ISSUER', 'http://localhost:8082/realms/php-auth'),
            clientId: $env('PHP_AUTH_OIDC_CLIENT_ID', 'php-auth-example'),
            clientSecret: $env('PHP_AUTH_OIDC_CLIENT_SECRET', 'php-auth-example-secret'),
            redirectUri: $env('PHP_AUTH_OIDC_REDIRECT_URI', 'http://127.0.0.1:8081/oidc/keycloak/callback'),
        ),
    ],
    passwordResetAttemptsPerIp: 5,
    emailVerificationAttemptsPerIp: 5,
    // Development only: the registration and reset messages are written here
    // instead of being sent.
    mailDirectory: __DIR__ . '/../var/mail',
    appBaseUrl: $env('PHP_AUTH_APP_URL', 'http://127.0.0.1:8081'),
    emailVerificationTokenLifetimeSeconds: 86400,
    pendingRegistrationRetentionSeconds: 604800,
);
