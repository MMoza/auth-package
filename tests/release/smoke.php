<?php

declare(strict_types=1);

/**
 * Smoke test of a clean installation of php-auth.
 *
 * Usage: php smoke.php <project-directory> <expected-version>
 */

use PhpAuth\Laravel\PhpAuthServiceProvider;
use PhpAuth\Oidc\OidcClient;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Symfony\PhpAuthBundle;

$project = arguments(1);
$expectedVersion = arguments(2);

require $project . '/vendor/autoload.php';

$packages = [
    'php-auth/core',
    'php-auth/laravel',
    'php-auth/persistence-pdo',
    'php-auth/oidc-client',
    'php-auth/symfony',
];

foreach ($packages as $package) {
    $installed = Composer\InstalledVersions::getPrettyVersion($package);

    if ($installed !== $expectedVersion) {
        throw new RuntimeException(sprintf(
            '%s is installed at %s; expected %s.',
            $package,
            $installed ?? 'an unknown version',
            $expectedVersion,
        ));
    }
}

$auth = PdoAuthFactory::create(new PDO('sqlite::memory:'));

if (!class_exists(OidcClient::class)) {
    throw new RuntimeException('The OpenID Connect client is not autoloadable.');
}

if (!class_exists(PhpAuthServiceProvider::class)) {
    throw new RuntimeException('The Laravel service provider is not autoloadable.');
}

if (!class_exists(PhpAuthBundle::class)) {
    throw new RuntimeException('The Symfony bundle is not autoloadable.');
}

fwrite(STDOUT, sprintf('Consumer install OK: %s.', implode(', ', $packages)) . PHP_EOL);

function arguments(int $position): string
{
    $arguments = $_SERVER['argv'] ?? [];
    $value = is_array($arguments) ? ($arguments[$position] ?? null) : null;

    if (!is_string($value) || $value === '') {
        throw new RuntimeException(sprintf('Missing argument %d.', $position));
    }

    return $value;
}
