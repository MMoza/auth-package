<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Token;

use Firebase\JWT\JWT;
use Nyholm\Psr7\Factory\Psr17Factory;
use PhpAuth\Core\Tests\Support\FrozenClock;
use PhpAuth\Oidc\Exception\IdTokenValidationException;
use PhpAuth\Oidc\Provider\DiscoveryDocument;
use PhpAuth\Oidc\Tests\Support\FakeHttpClient;
use PhpAuth\Oidc\Tests\Support\SigningKey;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PhpAuth\Oidc\Token\IdTokenClaims;
use PhpAuth\Oidc\Token\IdTokenValidator;
use PhpAuth\Oidc\Token\JwksProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdTokenValidator::class)]
#[CoversClass(JwksProvider::class)]
final class IdTokenValidatorTest extends TestCase
{
    private const string ACCESS_TOKEN = 'access-token-value';

    private const string ED25519_KID = 'ed25519-key';

    private FakeHttpClient $http;

    private FrozenClock $clock;

    private IdTokenValidator $validator;

    private DiscoveryDocument $document;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->http->respondWithJson(TestProvider::JWKS_URI, 200, SigningKey::shared()->jwks());
        $this->clock = new FrozenClock(TestProvider::now());
        $this->document = DiscoveryDocument::fromArray(TestProvider::discovery(), TestProvider::provider());
        $this->validator = new IdTokenValidator(new JwksProvider($this->http, new Psr17Factory()), $this->clock);
    }

    public function testAcceptsValidToken(): void
    {
        $claims = $this->validate(TestProvider::claims());

        self::assertSame('1092837465', $claims->subject->toString());
        self::assertSame(TestProvider::ISSUER, $claims->issuer);
        self::assertSame([TestProvider::CLIENT_ID], $claims->audiences);
        self::assertNull($claims->authorizedParty);
        self::assertSame('user@example.com', $claims->email);
        self::assertTrue($claims->emailVerified);
        self::assertSame(TestProvider::now()->getTimestamp() + 3600, $claims->expiresAt->getTimestamp());
    }

    public function testRejectsWrongNonce(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['nonce' => 'another-nonce']));
    }

    public function testRejectsWrongIssuer(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['iss' => 'https://evil.example.com']));
    }

    public function testRejectsAudienceWithoutThisClient(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['aud' => 'another-client']));
    }

    public function testAcceptsSeveralAudiencesWithAuthorizedParty(): void
    {
        $claims = $this->validate(TestProvider::claims([
            'aud' => ['another-client', TestProvider::CLIENT_ID],
            'azp' => TestProvider::CLIENT_ID,
        ]));

        self::assertSame(TestProvider::CLIENT_ID, $claims->authorizedParty);
    }

    public function testRejectsSeveralAudiencesWithoutAuthorizedParty(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['aud' => ['another-client', TestProvider::CLIENT_ID]]));
    }

    public function testRejectsSeveralAudiencesWithAnotherAuthorizedParty(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims([
            'aud' => ['another-client', TestProvider::CLIENT_ID],
            'azp' => 'another-client',
        ]));
    }

    public function testRejectsExpiredToken(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['exp' => TestProvider::now()->getTimestamp() - 3600]));
    }

    public function testRejectsTokenIssuedInTheFuture(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['iat' => TestProvider::now()->getTimestamp() + 3600]));
    }

    public function testRejectsTokenWithoutSubject(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['sub' => '']));
    }

    public function testRejectsSignatureOfAnotherKey(): void
    {
        $token = SigningKey::create()->sign(TestProvider::claims());

        $this->expectException(IdTokenValidationException::class);

        $this->validator->validate($token, TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
    }

    public function testRejectsUnknownKeyIdentifierAfterRefreshingOnce(): void
    {
        $token = SigningKey::shared()->sign(TestProvider::claims(), 'another-key');

        try {
            $this->validator->validate($token, TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
            self::fail('The token should have been rejected.');
        } catch (IdTokenValidationException) {
            self::assertSame(2, $this->http->countRequestsTo(TestProvider::JWKS_URI));
        }
    }

    public function testRejectsUnsignedToken(): void
    {
        $header = rtrim(strtr(base64_encode((string) json_encode(['alg' => 'none', 'kid' => SigningKey::KID])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode((string) json_encode(TestProvider::claims())), '+/', '-_'), '=');

        $this->expectException(IdTokenValidationException::class);

        $this->validator->validate($header . '.' . $payload . '.', TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
    }

    public function testRejectsTokenSignedWithASharedSecret(): void
    {
        $token = JWT::encode(TestProvider::claims(), 'a-shared-secret-of-at-least-32-bytes', 'HS256', SigningKey::KID);

        $this->expectException(IdTokenValidationException::class);

        $this->validator->validate($token, TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
    }

    public function testRejectsTokenThatIsNotAnIdToken(): void
    {
        $header = rtrim(strtr(base64_encode((string) json_encode([
            'alg' => 'RS256',
            'kid' => SigningKey::KID,
            'typ' => 'at+jwt',
        ])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode((string) json_encode(TestProvider::claims())), '+/', '-_'), '=');
        $token = $header . '.' . $payload . '.' . rtrim(strtr(base64_encode('signature'), '+/', '-_'), '=');

        $this->expectException(IdTokenValidationException::class);

        $this->validator->validate($token, TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
    }

    public function testAcceptsMatchingAccessTokenHash(): void
    {
        $claims = $this->validate(TestProvider::claims(['at_hash' => SigningKey::atHash(self::ACCESS_TOKEN)]));

        self::assertSame('1092837465', $claims->subject->toString());
    }

    public function testRejectsWrongAccessTokenHash(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validate(TestProvider::claims(['at_hash' => SigningKey::atHash('another-access-token')]));
    }

    public function testRejectsMalformedToken(): void
    {
        $this->expectException(IdTokenValidationException::class);

        $this->validator->validate('not.a.jwt', TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
    }

    public function testAcceptsATokenSignedWithEd25519(): void
    {
        $keyPair = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $this->respondWithEd25519Key($publicKey);

        $claims = TestProvider::claims([
            'at_hash' => self::atHash('sha512', self::ACCESS_TOKEN),
        ]);
        $token = JWT::encode($claims, base64_encode($secretKey), 'EdDSA', self::ED25519_KID);

        $validated = $this->validator->validate(
            $token,
            TestProvider::provider(),
            $this->edDsaDocument(),
            TestProvider::NONCE,
            self::ACCESS_TOKEN,
        );

        self::assertSame('1092837465', $validated->subject->toString());
    }

    public function testRejectsAWrongAccessTokenHashOnAnEd25519Token(): void
    {
        $keyPair = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        $this->respondWithEd25519Key($publicKey);

        $claims = TestProvider::claims([
            'at_hash' => self::atHash('sha512', 'another-access-token'),
        ]);
        $token = JWT::encode($claims, base64_encode($secretKey), 'EdDSA', self::ED25519_KID);

        $this->expectException(IdTokenValidationException::class);

        $this->validator->validate(
            $token,
            TestProvider::provider(),
            $this->edDsaDocument(),
            TestProvider::NONCE,
            self::ACCESS_TOKEN,
        );
    }

    private function respondWithEd25519Key(string $publicKey): void
    {
        $this->http->respondWithJson(TestProvider::JWKS_URI, 200, [
            'keys' => [
                [
                    'kty' => 'OKP',
                    'crv' => 'Ed25519',
                    'use' => 'sig',
                    'kid' => self::ED25519_KID,
                    'x' => rtrim(strtr(base64_encode($publicKey), '+/', '-_'), '='),
                ],
            ],
        ]);
    }

    private function edDsaDocument(): DiscoveryDocument
    {
        $discovery = TestProvider::discovery();
        $discovery['id_token_signing_alg_values_supported'] = ['EdDSA'];

        return DiscoveryDocument::fromArray($discovery, TestProvider::provider());
    }

    private static function atHash(string $algorithm, string $accessToken): string
    {
        $digest = hash($algorithm, $accessToken, true);

        return rtrim(strtr(base64_encode(substr($digest, 0, intdiv(strlen($digest), 2))), '+/', '-_'), '=');
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function validate(array $claims): IdTokenClaims
    {
        $token = SigningKey::shared()->sign($claims);

        return $this->validator->validate($token, TestProvider::provider(), $this->document, TestProvider::NONCE, self::ACCESS_TOKEN);
    }
}
