<?php

declare(strict_types=1);

namespace PhpAuth\Laravel;

use InvalidArgumentException;

/**
 * Typed view of config/php-auth.php.
 *
 * The configuration is validated once, when the container resolves Auth, so a
 * mistake fails with a clear message instead of a type error later.
 */
final readonly class PhpAuthConfig
{
    /**
     * @param array{
     *     login: string|null,
     *     register: string|null,
     *     password_reset: string|null,
     *     registration: string|null
     * } $rateLimiters
     * @param array{password_reset: string|null, email_verification: string|null} $senders
     */
    private function __construct(
        public string $dsn,
        public string $username,
        public string $password,
        public int $absoluteLifetimeSeconds,
        public int $idleTimeoutSeconds,
        public int $passwordResetTokenLifetimeSeconds,
        public int $emailVerificationTokenLifetimeSeconds,
        public int $pendingRegistrationRetentionSeconds,
        public ?string $migrationsPath,
        public array $senders,
        public array $rateLimiters,
    ) {
    }

    /**
     * @param array<array-key, mixed> $values
     */
    public static function fromArray(array $values): self
    {
        $connection = self::section($values, 'connection');
        $session = self::section($values, 'session');
        $passwordReset = self::section($values, 'password_reset');
        $registration = self::section($values, 'registration');
        $migrations = self::section($values, 'migrations');
        $senders = self::section($values, 'senders');
        $rateLimiters = self::section($values, 'rate_limiters');

        return new self(
            dsn: self::string($connection, 'dsn', 'connection.dsn'),
            username: self::string($connection, 'username', 'connection.username', allowEmpty: true),
            password: self::string($connection, 'password', 'connection.password', allowEmpty: true),
            absoluteLifetimeSeconds: self::positiveInt($session, 'absolute_lifetime_seconds', 'session.absolute_lifetime_seconds'),
            idleTimeoutSeconds: self::positiveInt($session, 'idle_timeout_seconds', 'session.idle_timeout_seconds'),
            passwordResetTokenLifetimeSeconds: self::positiveInt($passwordReset, 'token_lifetime_seconds', 'password_reset.token_lifetime_seconds'),
            emailVerificationTokenLifetimeSeconds: self::positiveInt(
                $registration,
                'email_verification_token_lifetime_seconds',
                'registration.email_verification_token_lifetime_seconds',
            ),
            pendingRegistrationRetentionSeconds: self::positiveInt(
                $registration,
                'pending_retention_seconds',
                'registration.pending_retention_seconds',
            ),
            migrationsPath: self::stringOrNull($migrations, 'path', 'migrations.path'),
            senders: [
                'password_reset' => self::classOrNull($senders, 'password_reset', 'senders.password_reset'),
                'email_verification' => self::classOrNull($senders, 'email_verification', 'senders.email_verification'),
            ],
            rateLimiters: [
                'login' => self::classOrNull($rateLimiters, 'login', 'rate_limiters.login'),
                'register' => self::classOrNull($rateLimiters, 'register', 'rate_limiters.register'),
                'password_reset' => self::classOrNull($rateLimiters, 'password_reset', 'rate_limiters.password_reset'),
                'registration' => self::classOrNull($rateLimiters, 'registration', 'rate_limiters.registration'),
            ],
        );
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private static function section(array $values, string $key): array
    {
        $section = $values[$key] ?? null;

        if (!is_array($section)) {
            throw new InvalidArgumentException(sprintf('php-auth.%s must be an array.', $key));
        }

        return $section;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function string(array $values, string $key, string $path, bool $allowEmpty = false): string
    {
        $value = $values[$key] ?? null;

        if (!is_string($value) || (!$allowEmpty && $value === '')) {
            throw new InvalidArgumentException(sprintf('php-auth.%s must be a%s string.', $path, $allowEmpty ? '' : ' non-empty'));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function stringOrNull(array $values, string $key, string $path): ?string
    {
        $value = $values[$key] ?? null;

        if ($value === null) {
            return null;
        }

        return self::string($values, $key, $path);
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function positiveInt(array $values, string $key, string $path): int
    {
        $value = $values[$key] ?? null;

        if (is_string($value) && preg_match('/^[1-9]\d*$/', $value) === 1) {
            $value = (int) $value;
        }

        if (!is_int($value) || $value < 1) {
            throw new InvalidArgumentException(sprintf('php-auth.%s must be a positive integer.', $path));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function classOrNull(array $values, string $key, string $path): ?string
    {
        $value = $values[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_string($value) || !class_exists($value)) {
            throw new InvalidArgumentException(sprintf('php-auth.%s must be null or an existing class name.', $path));
        }

        return $value;
    }
}
