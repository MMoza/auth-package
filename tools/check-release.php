<?php

declare(strict_types=1);

/**
 * Checks that a release version is coherent across the manifests, the lock file
 * and the changelog.
 *
 * Usage: php tools/check-release.php 0.1.0
 */

const RELEASE_PACKAGES = [
    'php-auth/core' => 'auth-core',
    'php-auth/laravel' => 'auth-laravel',
    'php-auth/persistence-pdo' => 'auth-persistence-pdo',
    'php-auth/oidc-client' => 'auth-oidc-client',
    'php-auth/symfony' => 'auth-symfony',
];

$root = dirname(__DIR__);
$arguments = $_SERVER['argv'] ?? [];
$version = is_array($arguments) && is_string($arguments[1] ?? null) ? $arguments[1] : '';

if (preg_match('/^(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)$/', $version) !== 1) {
    fail('Usage: php tools/check-release.php <major.minor.patch>');
}

$constraint = preg_replace('/^(\d+\.\d+)\.\d+$/', '^$1', $version);

if (!is_string($constraint)) {
    fail('The version could not be converted to a dependency constraint.');
}

$rootManifest = readJson($root . '/composer.json');
checkPathVersions($rootManifest, $version, 'composer.json');

foreach (RELEASE_PACKAGES as $package => $directory) {
    $manifest = readJson(sprintf('%s/packages/%s/composer.json', $root, $directory));

    foreach (dependenciesOf($manifest, sprintf('packages/%s/composer.json', $directory)) as $dependency => $declared) {
        if (!str_starts_with($dependency, 'php-auth/') || $dependency === $package) {
            continue;
        }

        expect(
            $declared === $constraint,
            sprintf('packages/%s/composer.json requires %s as %s; expected %s.', $directory, $dependency, $declared, $constraint),
        );
    }
}

$exampleManifest = readJson($root . '/examples/native-php/composer.json');
checkPathVersions($exampleManifest, $version, 'examples/native-php/composer.json');

$lock = readJson($root . '/composer.lock');
foreach (lockedPackages($lock) as $name => $lockedVersion) {
    if (array_key_exists($name, RELEASE_PACKAGES)) {
        expect(
            $lockedVersion === $version,
            sprintf('composer.lock pins %s at %s; expected %s. Run composer update.', $name, $lockedVersion, $version),
        );
    }
}

$changelog = file_get_contents($root . '/CHANGELOG.md');

if (!is_string($changelog)) {
    fail('CHANGELOG.md could not be read.');
}

expect(
    str_contains($changelog, '## [' . $version . ']'),
    sprintf('CHANGELOG.md has no "## [%s]" section.', $version),
);

fwrite(STDOUT, sprintf('Release %s is coherent.', $version) . PHP_EOL);

/**
 * @return array<string, mixed>
 */
function readJson(string $file): array
{
    $contents = file_get_contents($file);

    if (!is_string($contents)) {
        fail(sprintf('"%s" could not be read.', $file));
    }

    $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

    if (!is_array($decoded)) {
        fail(sprintf('"%s" is not a JSON object.', $file));
    }

    /** @var array<string, mixed> $decoded */
    return $decoded;
}

/**
 * @param array<string, mixed> $manifest
 */
function checkPathVersions(array $manifest, string $version, string $label): void
{
    $repositories = $manifest['repositories'] ?? null;

    if (!is_array($repositories)) {
        fail(sprintf('%s declares no repositories.', $label));
    }

    foreach ($repositories as $repository) {
        if (!is_array($repository) || ($repository['type'] ?? null) !== 'path') {
            continue;
        }

        $options = $repository['options'] ?? null;
        $versions = is_array($options) ? ($options['versions'] ?? null) : null;

        if (!is_array($versions)) {
            continue;
        }

        foreach (array_keys(RELEASE_PACKAGES) as $package) {
            $declared = $versions[$package] ?? null;

            if (!is_string($declared)) {
                fail(sprintf('%s does not pin %s in its path repository.', $label, $package));
            }

            expect(
                $declared === $version,
                sprintf('%s pins %s at %s; expected %s.', $label, $package, $declared, $version),
            );
        }

        return;
    }

    fail(sprintf('%s has no path repository with package versions.', $label));
}

/**
 * @param array<string, mixed> $manifest
 *
 * @return array<string, string>
 */
function dependenciesOf(array $manifest, string $label): array
{
    $require = $manifest['require'] ?? null;

    if (!is_array($require)) {
        return [];
    }

    $dependencies = [];

    foreach ($require as $name => $declared) {
        if (!is_string($name) || !is_string($declared)) {
            fail(sprintf('%s has an invalid dependency entry.', $label));
        }

        $dependencies[$name] = $declared;
    }

    return $dependencies;
}

/**
 * @param array<string, mixed> $lock
 *
 * @return array<string, string>
 */
function lockedPackages(array $lock): array
{
    $packages = $lock['packages'] ?? null;

    if (!is_array($packages)) {
        fail('composer.lock declares no packages.');
    }

    $locked = [];

    foreach ($packages as $package) {
        if (!is_array($package)) {
            continue;
        }

        $name = $package['name'] ?? null;
        $version = $package['version'] ?? null;

        if (is_string($name) && is_string($version)) {
            $locked[$name] = $version;
        }
    }

    return $locked;
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        fail($message);
    }
}

function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);

    exit(1);
}
