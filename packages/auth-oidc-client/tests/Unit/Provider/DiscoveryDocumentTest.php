<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Provider;

use PhpAuth\Oidc\Exception\DiscoveryException;
use PhpAuth\Oidc\Provider\DiscoveryDocument;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DiscoveryDocument::class)]
final class DiscoveryDocumentTest extends TestCase
{
    public function testReadsTheRequiredEndpoints(): void
    {
        $document = DiscoveryDocument::fromArray(TestProvider::discovery(), TestProvider::provider());

        self::assertSame(TestProvider::ISSUER, $document->issuer);
        self::assertSame(TestProvider::AUTHORIZATION_ENDPOINT, $document->authorizationEndpoint);
        self::assertSame(TestProvider::TOKEN_ENDPOINT, $document->tokenEndpoint);
        self::assertSame(TestProvider::JWKS_URI, $document->jwksUri);
        self::assertSame(['RS256'], $document->idTokenSigningAlgorithms);
    }

    public function testAlgorithmsAreOptional(): void
    {
        $data = TestProvider::discovery();
        unset($data['id_token_signing_alg_values_supported']);

        $document = DiscoveryDocument::fromArray($data, TestProvider::provider());

        self::assertSame([], $document->idTokenSigningAlgorithms);
    }

    public function testRejectsDocumentOfAnotherIssuer(): void
    {
        $data = TestProvider::discovery();
        $data['issuer'] = 'https://other.example.com';

        $this->expectException(DiscoveryException::class);

        DiscoveryDocument::fromArray($data, TestProvider::provider());
    }

    public function testRejectsMissingEndpoint(): void
    {
        $data = TestProvider::discovery();
        unset($data['token_endpoint']);

        $this->expectException(DiscoveryException::class);

        DiscoveryDocument::fromArray($data, TestProvider::provider());
    }

    public function testRejectsInsecureEndpoint(): void
    {
        $data = TestProvider::discovery();
        $data['jwks_uri'] = 'http://idp.example.com/jwks';

        $this->expectException(DiscoveryException::class);

        DiscoveryDocument::fromArray($data, TestProvider::provider());
    }

    public function testRejectsInvalidAlgorithms(): void
    {
        $data = TestProvider::discovery();
        $data['id_token_signing_alg_values_supported'] = 'RS256';

        $this->expectException(DiscoveryException::class);

        DiscoveryDocument::fromArray($data, TestProvider::provider());
    }
}
