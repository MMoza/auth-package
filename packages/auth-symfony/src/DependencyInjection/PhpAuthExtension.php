<?php

declare(strict_types=1);

namespace PhpAuth\Symfony\DependencyInjection;

use PDO;
use PhpAuth\Core\Auth;
use PhpAuth\Core\AuthRateLimiters;
use PhpAuth\Core\Domain\Credentials\PasswordResetPolicy;
use PhpAuth\Core\Domain\Identity\EmailVerificationPolicy;
use PhpAuth\Core\Domain\Identity\PendingRegistrationPolicy;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Persistence\Pdo\Migration\PdoMigrationRunner;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Reference;

final class PhpAuthExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{
         *     connection: array{dsn: string, username: string, password: string},
         *     session: array{absolute_lifetime_seconds: int, idle_timeout_seconds: int},
         *     password_reset: array{token_lifetime_seconds: int},
         *     registration: array{email_verification_token_lifetime_seconds: int, pending_retention_seconds: int},
         *     migrations: array{path: string|null},
         *     senders: array{password_reset: string|null, email_verification: string|null},
         *     rate_limiters: array{login: string|null, register: string|null, password_reset: string|null, registration: string|null}
         * } $config
         */
        $config = $this->processConfiguration(new Configuration(), $configs);

        if ($config['session']['idle_timeout_seconds'] > $config['session']['absolute_lifetime_seconds']) {
            throw new InvalidConfigurationException(
                'php_auth.session.idle_timeout_seconds must not exceed php_auth.session.absolute_lifetime_seconds.',
            );
        }

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.php');

        $container->getDefinition(PDO::class)->setArguments([
            $config['connection']['dsn'],
            $config['connection']['username'],
            $config['connection']['password'],
        ]);

        $container->getDefinition(Auth::class)->setArguments([
            new Reference(PDO::class),
            $this->policy(SessionExpirationPolicy::class, [
                $config['session']['absolute_lifetime_seconds'],
                $config['session']['idle_timeout_seconds'],
            ]),
            $this->policy(PasswordResetPolicy::class, [$config['password_reset']['token_lifetime_seconds']]),
            $this->rateLimiters($config['rate_limiters']),
            $this->optionalReference($config['senders']['password_reset']),
            $this->optionalReference($config['senders']['email_verification']),
            $this->policy(EmailVerificationPolicy::class, [
                $config['registration']['email_verification_token_lifetime_seconds'],
            ]),
            $this->policy(PendingRegistrationPolicy::class, [
                $config['registration']['pending_retention_seconds'],
            ]),
        ]);

        $runnerArguments = [new Reference(PDO::class)];

        if ($config['migrations']['path'] !== null) {
            $runnerArguments[] = $config['migrations']['path'];
        }

        $container->getDefinition(PdoMigrationRunner::class)->setArguments($runnerArguments);

        $container->setAlias('php_auth.pdo', PDO::class)->setPublic(true);
        $container->setAlias('php_auth.auth', Auth::class)->setPublic(true);
    }

    /**
     * @param list<int> $arguments
     */
    private function policy(string $class, array $arguments): Definition
    {
        return (new Definition($class))
            ->setFactory([$class, 'create'])
            ->setArguments($arguments);
    }

    /**
     * @param array{login: string|null, register: string|null, password_reset: string|null, registration: string|null} $limiters
     */
    private function rateLimiters(array $limiters): Definition
    {
        return new Definition(AuthRateLimiters::class, [
            $this->optionalReference($limiters['login']),
            $this->optionalReference($limiters['register']),
            $this->optionalReference($limiters['password_reset']),
            $this->optionalReference($limiters['registration']),
        ]);
    }

    private function optionalReference(?string $serviceId): ?Reference
    {
        return $serviceId === null ? null : new Reference($serviceId);
    }
}
