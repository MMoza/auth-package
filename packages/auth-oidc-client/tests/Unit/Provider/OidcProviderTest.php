<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Provider;

use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;
use PhpAuth\Oidc\Provider\OidcProvider;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(OidcProvider::class)]
final class OidcProviderTest extends TestCase
{
    public function testDefaults(): void
    {
        $provider = TestProvider::provider();

        self::assertSame(TestProvider::DISCOVERY_URL, $provider->discoveryUrl());
        self::assertSame(['openid', 'email', 'profile'], $provider->scopes);
        self::assertSame(TestProvider::ISSUER, $provider->normalizedIssuer());
    }

    public function testAcceptsHttpRedirectUriOnLocalhost(): void
    {
        $provider = new OidcProvider(
            id: TestProvider::providerId(),
            issuer: TestProvider::ISSUER,
            clientId: 'client',
            clientSecret: null,
            redirectUri: 'http://localhost:8080/oidc/callback',
        );

        self::assertSame('http://localhost:8080/oidc/callback', $provider->redirectUri);
    }

    /**
     * @param list<string> $scopes
     */
    #[DataProvider('invalidConfigurations')]
    public function testRejectsInvalidConfiguration(
        string $issuer,
        string $clientId,
        string $redirectUri,
        array $scopes,
    ): void {
        $this->expectException(ProviderConfigurationException::class);

        new OidcProvider(
            id: TestProvider::providerId(),
            issuer: $issuer,
            clientId: $clientId,
            clientSecret: 'secret',
            redirectUri: $redirectUri,
            scopes: $scopes,
        );
    }

    /**
     * @return array<string, array{string, string, string, list<string>}>
     */
    public static function invalidConfigurations(): array
    {
        return [
            'http issuer' => ['http://idp.example.com', 'client', 'https://app.example.com/cb', ['openid']],
            'issuer without host' => ['idp.example.com', 'client', 'https://app.example.com/cb', ['openid']],
            'issuer with query' => ['https://idp.example.com/?a=1', 'client', 'https://app.example.com/cb', ['openid']],
            'empty client id' => ['https://idp.example.com', '', 'https://app.example.com/cb', ['openid']],
            'http redirect uri outside localhost' => ['https://idp.example.com', 'client', 'http://app.example.com/cb', ['openid']],
            'scopes without openid' => ['https://idp.example.com', 'client', 'https://app.example.com/cb', ['email']],
            'scope with space' => ['https://idp.example.com', 'client', 'https://app.example.com/cb', ['openid', 'a b']],
        ];
    }

    public function testRejectsHttpDiscoveryUrl(): void
    {
        $this->expectException(ProviderConfigurationException::class);

        new OidcProvider(
            id: ProviderId::fromString('keycloak'),
            issuer: 'https://idp.example.com',
            clientId: 'client',
            clientSecret: null,
            redirectUri: 'https://app.example.com/cb',
            discoveryUrl: 'http://idp.example.com/.well-known/openid-configuration',
        );
    }
}
