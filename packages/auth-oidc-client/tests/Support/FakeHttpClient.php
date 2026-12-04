<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Support;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * PSR-18 client that answers with canned responses and records the requests.
 */
final class FakeHttpClient implements ClientInterface
{
    /** @var array<string, ResponseInterface> */
    private array $responses = [];

    /** @var list<RequestInterface> */
    private array $requests = [];

    public function respondWith(string $url, int $status, string $body): void
    {
        $this->responses[$url] = new Response($status, ['Content-Type' => 'application/json'], $body);
    }

    public function respondWithJson(string $url, int $status, mixed $data): void
    {
        $this->respondWith($url, $status, (string) json_encode($data));
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $url = (string) $request->getUri();

        return $this->responses[$url]
            ?? throw new RuntimeException(sprintf('No response is configured for "%s".', $url));
    }

    /**
     * @return list<RequestInterface>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    public function countRequestsTo(string $url): int
    {
        $count = 0;

        foreach ($this->requests as $request) {
            if ((string) $request->getUri() === $url) {
                $count++;
            }
        }

        return $count;
    }

    public function lastRequest(): RequestInterface
    {
        $request = end($this->requests);

        if ($request === false) {
            throw new RuntimeException('No request has been sent.');
        }

        return $request;
    }
}
