<?php

declare(strict_types=1);

namespace PhpAuth\Laravel\Tests\Unit;

use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use InvalidArgumentException;
use PhpAuth\Core\Auth;
use PhpAuth\Laravel\Console\MigrateCommand;
use PhpAuth\Laravel\Console\PurgeCommand;
use PhpAuth\Laravel\PhpAuthServiceProvider;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use PHPUnit\Framework\TestCase;

final class PhpAuthServiceProviderTest extends TestCase
{
    public function testItRegistersAuthAndTheMigrationRunner(): void
    {
        $app = $this->application();

        $auth = $app->make(Auth::class);

        self::assertInstanceOf(Auth::class, $auth);
        self::assertSame($auth, $app->make(Auth::class));
        self::assertSame($app->make(Auth::class), $app->make('php-auth.auth'));
        self::assertInstanceOf(PdoMigrationRunner::class, $app->make(PdoMigrationRunner::class));
    }

    public function testItMergesThePackageConfigurationWithTheApplicationOne(): void
    {
        $app = $this->application();
        $repository = $app->make('config');

        self::assertInstanceOf(Repository::class, $repository);
        self::assertSame('sqlite::memory:', $repository->get('php-auth.connection.dsn'));
        self::assertSame(600, $repository->get('php-auth.session.idle_timeout_seconds'));
    }

    public function testItRejectsASenderThatDoesNotImplementTheContract(): void
    {
        $app = $this->application(['senders' => [
            'password_reset' => 'stdClass',
            'email_verification' => null,
        ]]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must implement');

        $app->make(Auth::class);
    }

    public function testTheCommandsExposeTheirNamesAndOptions(): void
    {
        $app = $this->application();

        $migrate = new MigrateCommand($app->make(PdoMigrationRunner::class));
        $purge = new PurgeCommand($app->make(Auth::class));

        self::assertSame('php-auth:migrate', $migrate->getName());
        self::assertSame('php-auth:purge', $purge->getName());
        self::assertTrue($purge->getDefinition()->hasOption('sessions'));
        self::assertTrue($purge->getDefinition()->hasOption('registrations'));
        self::assertTrue($purge->getDefinition()->hasOption('password-resets'));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function application(array $overrides = []): Application
    {
        $app = new Application(dirname(__DIR__, 2));
        $app->instance('config', new Repository([
            'php-auth' => array_replace_recursive(self::configuration(), $overrides),
        ]));
        $app->register(PhpAuthServiceProvider::class);

        return $app;
    }

    /**
     * @return array<string, mixed>
     */
    private static function configuration(): array
    {
        return [
            'connection' => [
                'dsn' => 'sqlite::memory:',
                'username' => '',
                'password' => '',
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
