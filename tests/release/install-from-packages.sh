#!/usr/bin/env bash
#
# Installs the packages in a clean project, as a consumer would, and runs a
# smoke test against them. It uses path repositories because Packagist is a
# manual step, but the manifests and the autoload are the real ones.
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
version="$(php -r '
$manifest = json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
echo $manifest["repositories"][0]["options"]["versions"]["php-auth/core"];
' "$root/composer.json")"

if [ -z "$version" ]; then
    echo "The package version could not be read from composer.json." >&2
    exit 1
fi

temp="$(mktemp -d "${TMPDIR:-/tmp}/php-auth-install.XXXXXX")"
trap 'rm -rf "$temp"' EXIT

cat > "$temp/composer.json" <<JSON
{
    "name": "php-auth/release-check",
    "type": "project",
    "require": {
        "php-auth/core": "$version",
        "php-auth/laravel": "$version",
        "php-auth/persistence-pdo": "$version",
        "php-auth/oidc-client": "$version",
        "php-auth/symfony": "$version"
    },
    "repositories": [
        {
            "type": "path",
            "url": "$root/packages/*",
            "options": {
                "versions": {
                    "php-auth/core": "$version",
                    "php-auth/laravel": "$version",
                    "php-auth/persistence-pdo": "$version",
                    "php-auth/oidc-client": "$version",
                    "php-auth/symfony": "$version"
                }
            }
        }
    ],
    "config": {
        "allow-plugins": false
    },
    "minimum-stability": "stable"
}
JSON

cd "$temp"
composer install --no-interaction --no-progress --prefer-dist

php "$root/tests/release/smoke.php" "$temp" "$version"
