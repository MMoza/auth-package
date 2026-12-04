<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Token;

use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Oidc\Exception\TokenExchangeException;
use PhpAuth\Oidc\Provider\DiscoveryDocument;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PhpAuth\Oidc\Token\TokenEndpointClient;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TokenEndpointClient::class)]
final class TokenEndpointClientTest extends TestCase
{
    private FakeHttpClient $http;

    private TokenEndpointClient $client;

    private DiscoveryDocument $document;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->client = new TokenEndpointClient($this->http, new Psr17Factory(), new Psr17Factory());
        $this->document = DiscoveryDocument::fromArray(TestProvider::discovery(), TestProvider::provider());
    }

    public function testSendsTheCodeWithClientAuthentication(): void
    {
        $this->respondWithTokens();

        $tokens = $this->client->exchange(TestProvider::provider(), $this->document, 'the-code', 'the-verifier');

        $request = $this->http->lastRequest();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('application/x-www-form-urlencoded', $request->getHeaderLine('Content-Type'));
        self::assertSame(
            'Basic ' . base64_encode(TestProvider::CLIENT_ID . ':' . TestProvider::CLIENT_SECRET),
            $request->getHeaderLine('Authorization'),
        );

        parse_str((string) $request->getBody(), $body);

        self::assertSame([
            'grant_type' => 'authorization_code',
            'code' => 'the-code',
            'redirect_uri' => TestProvider::REDIRECT_URI,
            'client_id' => TestProvider::CLIENT_ID,
            'code_verifier' => 'the-verifier',
        ], $body);
        self::assertSame('access-token', $tokens->accessToken);
        self::assertSame('id-token', $tokens->idToken);
    }

    public function testPublicClientSendsNoAuthorizationHeader(): void
    {
        $this->respondWithTokens();

        $this->client->exchange(TestProvider::provider(null), $this->document, 'the-code', 'the-verifier');

        self::assertFalse($this->http->lastRequest()->hasHeader('Authorization'));
    }

    public function testRejectsErrorResponse(): void
    {
        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 400, ['error' => 'invalid_grant']);

        $this->expectException(TokenExchangeException::class);
        $this->expectExceptionMessage('invalid_grant');

        $this->client->exchange(TestProvider::provider(), $this->document, 'the-code', 'the-verifier');
    }

    public function testRejectsResponseWithoutIdToken(): void
    {
        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'token_type' => 'Bearer',
        ]);

        $this->expectException(TokenExchangeException::class);

        $this->client->exchange(TestProvider::provider(), $this->document, 'the-code', 'the-verifier');
    }

    public function testRejectsTokenTypeThatIsNotBearer(): void
    {
        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'id_token' => 'id-token',
            'token_type' => 'MAC',
        ]);

        $this->expectException(TokenExchangeException::class);

        $this->client->exchange(TestProvider::provider(), $this->document, 'the-code', 'the-verifier');
    }

    private function respondWithTokens(): void
    {
        $this->http->respondWithJson(TestProvider::TOKEN_ENDPOINT, 200, [
            'access_token' => 'access-token',
            'id_token' => 'id-token',
            'token_type' => 'Bearer',
        ]);
    }
}
