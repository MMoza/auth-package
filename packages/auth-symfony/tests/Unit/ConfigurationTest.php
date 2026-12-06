<?php

declare(strict_types=1);

namespace PhpAuth\Symfony\Tests\Unit;

use PhpAuth\Symfony\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    public function testItProvidesDefaultsForEverythingButTheConnection(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'connection' => ['dsn' => 'mysql:host=127.0.0.1;dbname=php_auth'],
        ]]);

        $session = $config['session'] ?? null;
        $passwordReset = $config['password_reset'] ?? null;
        $registration = $config['registration'] ?? null;
        $migrations = $config['migrations'] ?? null;
        $senders = $config['senders'] ?? null;
        $rateLimiters = $config['rate_limiters'] ?? null;

        self::assertIsArray($session);
        self::assertIsArray($passwordReset);
        self::assertIsArray($registration);
        self::assertIsArray($migrations);
        self::assertIsArray($senders);
        self::assertIsArray($rateLimiters);

        self::assertSame(43200, $session['absolute_lifetime_seconds'] ?? null);
        self::assertSame(1800, $session['idle_timeout_seconds'] ?? null);
        self::assertSame(3600, $passwordReset['token_lifetime_seconds'] ?? null);
        self::assertSame(86400, $registration['email_verification_token_lifetime_seconds'] ?? null);
        self::assertSame(604800, $registration['pending_retention_seconds'] ?? null);
        self::assertNull($migrations['path'] ?? null);
        self::assertNull($senders['email_verification'] ?? null);
        self::assertNull($rateLimiters['login'] ?? null);
    }
}
