<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Provider;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Oidc\Exception\DiscoveryException;
use PhpAuth\Oidc\Provider\DiscoveryClient;
use PhpAuth\Oidc\Tests\Support\ArrayCache;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DiscoveryClient::class)]
final class DiscoveryClientTest extends TestCase
{
    private FakeHttpClient $http;

    private ArrayCache $cache;

    private DiscoveryClient $client;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->cache = new ArrayCache();
        $this->client = new DiscoveryClient($this->http, new Psr17Factory(), $this->cache);
    }

    public function testFetchesTheDocument(): void
    {
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());

        $document = $this->client->documentFor(TestProvider::provider());

        self::assertSame(TestProvider::TOKEN_ENDPOINT, $document->tokenEndpoint);
        self::assertSame(1, $this->http->countRequestsTo(TestProvider::DISCOVERY_URL));
    }

    public function testServesTheDocumentFromTheCache(): void
    {
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->client->documentFor(TestProvider::provider());

        $this->client->documentFor(TestProvider::provider());

        self::assertSame(1, $this->http->countRequestsTo(TestProvider::DISCOVERY_URL));
    }

    public function testRefetchesWhenTheCachedEntryIsInvalid(): void
    {
        $this->http->respondWithJson(TestProvider::DISCOVERY_URL, 200, TestProvider::discovery());
        $this->client->documentFor(TestProvider::provider());

        $this->cache->clear();
        $this->cache->set('php-auth.oidc.discovery.' . hash('sha256', TestProvider::DISCOVERY_URL), ['issuer' => 'nope']);

        $document = $this->client->documentFor(TestProvider::provider());

        self::assertSame(TestProvider::TOKEN_ENDPOINT, $document->tokenEndpoint);
        self::assertSame(2, $this->http->countRequestsTo(TestProvider::DISCOVERY_URL));
    }

    public function testRejectsErrorResponse(): void
    {
        $this->http->respondWith(TestProvider::DISCOVERY_URL, 404, '');

        $this->expectException(DiscoveryException::class);

        $this->client->documentFor(TestProvider::provider());
    }

    public function testRejectsResponseThatIsNotJson(): void
    {
        $this->http->respondWith(TestProvider::DISCOVERY_URL, 200, 'not json');

        $this->expectException(DiscoveryException::class);

        $this->client->documentFor(TestProvider::provider());
    }
}
