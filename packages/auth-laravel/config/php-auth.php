<?php

declare(strict_types=1);

return [
    'connection' => [
        'dsn' => env('PHP_AUTH_DSN', 'mysql:host=127.0.0.1;port=3306;dbname=php_auth;charset=utf8mb4'),
        'username' => env('PHP_AUTH_DB_USER', ''),
        'password' => env('PHP_AUTH_DB_PASSWORD', ''),
    ],

    'session' => [
        'absolute_lifetime_seconds' => (int) env('PHP_AUTH_SESSION_ABSOLUTE_LIFETIME', 43200),
        'idle_timeout_seconds' => (int) env('PHP_AUTH_SESSION_IDLE_TIMEOUT', 1800),
    ],

    'password_reset' => [
        'token_lifetime_seconds' => (int) env('PHP_AUTH_PASSWORD_RESET_TOKEN_LIFETIME', 3600),
    ],

    'registration' => [
        'email_verification_token_lifetime_seconds' => (int) env('PHP_AUTH_EMAIL_VERIFICATION_TOKEN_LIFETIME', 86400),
        'pending_retention_seconds' => (int) env('PHP_AUTH_PENDING_REGISTRATION_RETENTION', 604800),
    ],

    'migrations' => [
        // null uses the SQL shipped with php-auth/persistence-pdo.
        'path' => env('PHP_AUTH_MIGRATIONS_PATH'),
    ],

    // Class names of services that implement the core interfaces. Null disables
    // the feature: without a password reset sender the core skips that flow,
    // and without an email verification sender registration is direct.
    'senders' => [
        'password_reset' => env('PHP_AUTH_PASSWORD_RESET_SENDER'),
        'email_verification' => env('PHP_AUTH_EMAIL_VERIFICATION_SENDER'),
    ],

    // Class names of services that implement RateLimiterInterface.
    'rate_limiters' => [
        'login' => env('PHP_AUTH_LOGIN_RATE_LIMITER'),
        'register' => env('PHP_AUTH_REGISTER_RATE_LIMITER'),
        'password_reset' => env('PHP_AUTH_PASSWORD_RESET_RATE_LIMITER'),
        'registration' => env('PHP_AUTH_REGISTRATION_RATE_LIMITER'),
    ],
];
