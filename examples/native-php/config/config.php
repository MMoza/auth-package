<?php

declare(strict_types=1);

use PhpAuth\Example\NativePhp\Config;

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
);
