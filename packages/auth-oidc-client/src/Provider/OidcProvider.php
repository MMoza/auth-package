<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Provider;

use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;

/**
 * Configuration of one OpenID Connect provider.
 *
 * The issuer must be an HTTPS URL. The redirect URI may use HTTP only on
 * localhost, for development.
 */
final readonly class OidcProvider
{
    public const array DEFAULT_SCOPES = ['openid', 'email', 'profile'];

    /**
     * @param list<string> $scopes
     */
    public function __construct(
        public ProviderId $id,
        public string $issuer,
        public string $clientId,
        public ?string $clientSecret,
        public string $redirectUri,
        public array $scopes = self::DEFAULT_SCOPES,
        public ?string $discoveryUrl = null,
    ) {
        $normalizedIssuer = rtrim($issuer, '/');

        if (!self::isSecureUrl($normalizedIssuer)) {
            throw new ProviderConfigurationException('The issuer must be an HTTPS URL.');
        }

        if ($clientId === '') {
            throw new ProviderConfigurationException('The client identifier must not be empty.');
        }

        if ($clientSecret === '') {
            throw new ProviderConfigurationException('The client secret must not be an empty string.');
        }

        if (!self::isSecureUrl($redirectUri)) {
            throw new ProviderConfigurationException('The redirect URI must be an HTTPS URL, or HTTP on localhost.');
        }

        if ($scopes === [] || !in_array('openid', $scopes, true)) {
            throw new ProviderConfigurationException('The scopes must include "openid".');
        }

        foreach ($scopes as $scope) {
            if ($scope === '' || str_contains($scope, ' ')) {
                throw new ProviderConfigurationException('Every scope must be a non-empty token without spaces.');
            }
        }

        if ($discoveryUrl !== null && !self::isSecureUrl($discoveryUrl)) {
            throw new ProviderConfigurationException('The discovery URL must be an HTTPS URL.');
        }
    }

    public function normalizedIssuer(): string
    {
        return rtrim($this->issuer, '/');
    }

    public function discoveryUrl(): string
    {
        return $this->discoveryUrl ?? $this->normalizedIssuer() . '/.well-known/openid-configuration';
    }

    private static function isSecureUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        if (isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }

        if ($parts['scheme'] === 'https') {
            return true;
        }

        return $parts['scheme'] === 'http' && in_array($parts['host'], ['localhost', '127.0.0.1'], true);
    }
}
