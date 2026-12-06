<?php

declare(strict_types=1);

namespace PhpAuth\Laravel\Tests\Unit;

use InvalidArgumentException;
use PhpAuth\Laravel\PhpAuthConfig;
use PHPUnit\Framework\TestCase;

final class PhpAuthConfigTest extends TestCase
{
    public function testItReadsEverySection(): void
    {
        $config = PhpAuthConfig::fromArray(self::values());

        self::assertSame('sqlite::memory:', $config->dsn);
        self::assertSame('php_auth', $config->username);
        self::assertSame(3600, $config->absoluteLifetimeSeconds);
        self::assertSame(600, $config->idleTimeoutSeconds);
        self::assertNull($config->migrationsPath);
        self::assertSame(['password_reset' => null, 'email_verification' => null], $config->senders);
    }

    public function testItAcceptsNumericStringsFromEnvironmentVariables(): void
    {
        $values = self::values();
        $values['session'] = [
            'absolute_lifetime_seconds' => '3600',
            'idle_timeout_seconds' => '600',
        ];

        $config = PhpAuthConfig::fromArray($values);

        self::assertSame(3600, $config->absoluteLifetimeSeconds);
        self::assertSame(600, $config->idleTimeoutSeconds);
    }

    public function testItRejectsANonPositiveLifetime(): void
    {
        $values = self::values();
        $values['session'] = [
            'absolute_lifetime_seconds' => 0,
            'idle_timeout_seconds' => 600,
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('php-auth.session.absolute_lifetime_seconds');

        PhpAuthConfig::fromArray($values);
    }

    public function testItRejectsAnUnknownSenderClass(): void
    {
        $values = self::values();
        $values['senders'] = [
            'password_reset' => 'PhpAuth\\Missing\\Sender',
            'email_verification' => null,
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('php-auth.senders.password_reset');

        PhpAuthConfig::fromArray($values);
    }

    /**
     * @return array<string, mixed>
     */
    private static function values(): array
    {
        return [
            'connection' => [
                'dsn' => 'sqlite::memory:',
                'username' => 'php_auth',
                'password' => 'secret',
            ],
            'session' => [
                'absolute_lifetime_seconds' => 3600,
                'idle_timeout_seconds' => 600,
            ],
            'password_reset' => [
                'token_lifetime_seconds' => 1800,
            ],
            'registration' => [
                'email_verification_token_lifetime_seconds' => 86400,
                'pending_retention_seconds' => 604800,
            ],
            'migrations' => [
                'path' => null,
            ],
            'senders' => [
                'password_reset' => null,
                'email_verification' => null,
            ],
            'rate_limiters' => [
                'login' => null,
                'register' => null,
                'password_reset' => null,
                'registration' => null,
            ],
        ];
    }
}
