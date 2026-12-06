<?php

declare(strict_types=1);

namespace PhpAuth\Symfony\Tests\Unit;

use PhpAuth\Core\Auth;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Symfony\Command\MigrateCommand;
use PhpAuth\Symfony\Command\PurgeCommand;
use PhpAuth\Symfony\DependencyInjection\PhpAuthExtension;
use PhpAuth\Symfony\PhpAuthBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class PhpAuthExtensionTest extends TestCase
{
    public function testItRegistersAuthAndTheCommands(): void
    {
        $container = new ContainerBuilder();
        (new PhpAuthExtension())->load([self::configuration()], $container);

        self::assertTrue($container->hasDefinition(Auth::class));
        self::assertSame([PdoAuthFactory::class, 'create'], $container->getDefinition(Auth::class)->getFactory());
        self::assertTrue($container->hasDefinition(MigrateCommand::class));
        self::assertTrue($container->hasDefinition(PurgeCommand::class));
        self::assertTrue($container->getDefinition(MigrateCommand::class)->hasTag('console.command'));
        self::assertTrue($container->getDefinition(PurgeCommand::class)->hasTag('console.command'));
        self::assertTrue($container->hasAlias('php_auth.auth'));

        $container->compile();

        self::assertInstanceOf(Auth::class, $container->get(Auth::class));
        self::assertSame($container->get(Auth::class), $container->get('php_auth.auth'));
    }

    public function testTheBundleLoadsTheExtension(): void
    {
        self::assertInstanceOf(PhpAuthExtension::class, (new PhpAuthBundle())->getContainerExtension());
    }

    public function testItRejectsAnIdleTimeoutLongerThanTheSession(): void
    {
        $config = self::configuration();
        $config['session']['idle_timeout_seconds'] = 7200;

        $this->expectException(InvalidConfigurationException::class);

        (new PhpAuthExtension())->load([$config], new ContainerBuilder());
    }

    /**
     * @return array{
     *     connection: array{dsn: string, username: string, password: string},
     *     session: array{absolute_lifetime_seconds: int, idle_timeout_seconds: int}
     * }
     */
    private static function configuration(): array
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
        ];
    }
}
