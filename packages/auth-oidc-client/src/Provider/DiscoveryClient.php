<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Provider;

use PhpAuth\Oidc\Exception\DiscoveryException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\SimpleCache\CacheInterface;
use Throwable;

/**
 * Fetches the discovery document of a provider, with an optional cache.
 */
final readonly class DiscoveryClient
{
    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private ?CacheInterface $cache = null,
        private int $ttlSeconds = 3600,
    ) {
    }

    public function documentFor(OidcProvider $provider): DiscoveryDocument
    {
        $url = $provider->discoveryUrl();
        $cacheKey = 'php-auth.oidc.discovery.' . hash('sha256', $url);

        if ($this->cache !== null) {
            $cached = $this->cache->get($cacheKey);

            if (is_array($cached)) {
                try {
                    return DiscoveryDocument::fromArray($cached, $provider);
                } catch (Throwable) {
                    // A stale or invalid entry is discarded and fetched again.
                }
            }
        }

        $document = $this->fetch($url, $provider);

        if ($this->cache !== null) {
            $this->cache->set($cacheKey, $document->toArray(), $this->ttlSeconds);
        }

        return $document;
    }

    private function fetch(string $url, OidcProvider $provider): DiscoveryDocument
    {
        $request = $this->requestFactory->createRequest('GET', $url)->withHeader('Accept', 'application/json');

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new DiscoveryException('The discovery document could not be fetched.', 0, $exception);
        }

        if ($response->getStatusCode() !== 200) {
            throw new DiscoveryException('The discovery document could not be fetched.');
        }

        $data = json_decode((string) $response->getBody(), true);

        if (!is_array($data)) {
            throw new DiscoveryException('The discovery document is not a JSON object.');
        }

        return DiscoveryDocument::fromArray($data, $provider);
    }
}
