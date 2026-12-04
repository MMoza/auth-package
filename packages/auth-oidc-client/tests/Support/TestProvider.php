<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Provider\OidcProvider;

/**
 * The provider and endpoints used by the tests.
 */
final class TestProvider
{
    public const string ISSUER = 'https://idp.example.com';
    public const string DISCOVERY_URL = self::ISSUER . '/.well-known/openid-configuration';
    public const string AUTHORIZATION_ENDPOINT = self::ISSUER . '/authorize';
    public const string TOKEN_ENDPOINT = self::ISSUER . '/token';
    public const string JWKS_URI = self::ISSUER . '/jwks';
    public const string CLIENT_ID = 'php-auth-client';
    public const string CLIENT_SECRET = 'client-secret';
    public const string REDIRECT_URI = 'https://app.example.com/oidc/callback';
    public const string PROVIDER_ID = 'keycloak';
    public const string NONCE = 'expected-nonce-value';

    public static function provider(?string $clientSecret = self::CLIENT_SECRET): OidcProvider
    {
        return new OidcProvider(
            id: self::providerId(),
            issuer: self::ISSUER,
            clientId: self::CLIENT_ID,
            clientSecret: $clientSecret,
            redirectUri: self::REDIRECT_URI,
        );
    }

    public static function providerId(): ProviderId
    {
        return ProviderId::fromString(self::PROVIDER_ID);
    }

    /**
     * @return array<string, mixed>
     */
    public static function discovery(): array
    {
        return [
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::AUTHORIZATION_ENDPOINT,
            'token_endpoint' => self::TOKEN_ENDPOINT,
            'jwks_uri' => self::JWKS_URI,
            'id_token_signing_alg_values_supported' => ['RS256'],
        ];
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    public static function claims(array $overrides = []): array
    {
        $now = self::now()->getTimestamp();

        return [
            'iss' => self::ISSUER,
            'sub' => '1092837465',
            'aud' => self::CLIENT_ID,
            'exp' => $now + 3600,
            'iat' => $now - 10,
            'nonce' => self::NONCE,
            'email' => 'user@example.com',
            'email_verified' => true,
            ...$overrides,
        ];
    }
}
