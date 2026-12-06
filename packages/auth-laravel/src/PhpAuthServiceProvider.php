<?php

declare(strict_types=1);

namespace PhpAuth\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use PDO;
use PhpAuth\Core\Auth;
use PhpAuth\Core\AuthRateLimiters;
use PhpAuth\Core\Contracts\Notification\EmailVerificationSenderInterface;
use PhpAuth\Core\Contracts\Notification\PasswordResetSenderInterface;
use PhpAuth\Core\Contracts\Security\RateLimiterInterface;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Laravel\Console\MigrateCommand;
use PhpAuth\Laravel\Console\PurgeCommand;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoConnectionFactory;
use ReflectionClass;
use RuntimeException;

/**
 * Wires php-auth into a Laravel application (ADR 0026).
 *
 * It only translates the Laravel configuration into the core graph: routes,
 * middleware and views stay in the application.
 */
final class PhpAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/php-auth.php', 'php-auth');

        $this->app->singleton(PDO::class, function (): PDO {
            $config = $this->config();

            return PdoConnectionFactory::create($config->dsn, $config->username, $config->password);
        });
        $this->app->alias(PDO::class, 'php-auth.pdo');

        $this->app->singleton(Auth::class, function (): Auth {
            $config = $this->config();

            return PdoAuthFactory::create(
                pdo: $this->app->make(PDO::class),
                sessionPolicy: SessionExpirationPolicy::create(
                    $config->absoluteLifetimeSeconds,
                    $config->idleTimeoutSeconds,
                ),
                passwordResetPolicy: PasswordResetPolicy::create($config->passwordResetTokenLifetimeSeconds),
                rateLimiters: $this->rateLimiters($config),
                passwordResetSender: $this->passwordResetSender($config),
                emailVerificationSender: $this->emailVerificationSender($config),
                emailVerificationPolicy: EmailVerificationPolicy::create(
                    $config->emailVerificationTokenLifetimeSeconds,
                ),
                pendingRegistrationPolicy: PendingRegistrationPolicy::create(
                    $config->pendingRegistrationRetentionSeconds,
                ),
            );
        });
        $this->app->alias(Auth::class, 'php-auth.auth');

        $this->app->singleton(PdoMigrationRunner::class, function (): PdoMigrationRunner {
            return new PdoMigrationRunner(
                $this->app->make(PDO::class),
                $this->config()->migrationsPath ?? $this->defaultMigrationsPath(),
            );
        });
    }

    public function boot(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/php-auth.php' => $this->app->basePath('config/php-auth.php'),
        ], 'php-auth-config');

        $this->publishes([
            $this->defaultMigrationsPath() => $this->app->basePath('database/php-auth'),
        ], 'php-auth-migrations');

        $this->commands([
            MigrateCommand::class,
            PurgeCommand::class,
        ]);
    }

    private function config(): PhpAuthConfig
    {
        $repository = $this->app->make('config');

        if (!$repository instanceof Repository) {
            throw new RuntimeException('Laravel did not bind a configuration repository.');
        }

        $values = $repository->get('php-auth', []);

        if (!is_array($values)) {
            throw new RuntimeException('php-auth configuration must be an array.');
        }

        return PhpAuthConfig::fromArray($values);
    }

    private function rateLimiters(PhpAuthConfig $config): AuthRateLimiters
    {
        return new AuthRateLimiters(
            login: $this->rateLimiter($config->rateLimiters['login'], 'login'),
            register: $this->rateLimiter($config->rateLimiters['register'], 'register'),
            passwordReset: $this->rateLimiter($config->rateLimiters['password_reset'], 'password_reset'),
            registration: $this->rateLimiter($config->rateLimiters['registration'], 'registration'),
        );
    }

    private function rateLimiter(?string $class, string $purpose): ?RateLimiterInterface
    {
        if ($class === null) {
            return null;
        }

        $limiter = $this->app->make($class);

        if (!$limiter instanceof RateLimiterInterface) {
            throw new InvalidArgumentException(sprintf(
                'The rate limiter "%s" must implement %s.',
                $class,
                RateLimiterInterface::class,
            ));
        }

        return $limiter;
    }

    private function passwordResetSender(PhpAuthConfig $config): ?PasswordResetSenderInterface
    {
        $class = $config->senders['password_reset'];

        if ($class === null) {
            return null;
        }

        $sender = $this->app->make($class);

        if (!$sender instanceof PasswordResetSenderInterface) {
            throw new InvalidArgumentException(sprintf(
                'The password reset sender "%s" must implement %s.',
                $class,
                PasswordResetSenderInterface::class,
            ));
        }

        return $sender;
    }

    private function emailVerificationSender(PhpAuthConfig $config): ?EmailVerificationSenderInterface
    {
        $class = $config->senders['email_verification'];

        if ($class === null) {
            return null;
        }

        $sender = $this->app->make($class);

        if (!$sender instanceof EmailVerificationSenderInterface) {
            throw new InvalidArgumentException(sprintf(
                'The email verification sender "%s" must implement %s.',
                $class,
                EmailVerificationSenderInterface::class,
            ));
        }

        return $sender;
    }

    private function defaultMigrationsPath(): string
    {
        $file = (new ReflectionClass(PdoMigrationRunner::class))->getFileName();

        if ($file === false) {
            throw new RuntimeException('The path of the PDO migrations could not be resolved.');
        }

        return dirname($file, 3) . '/database/migrations';
    }
}
