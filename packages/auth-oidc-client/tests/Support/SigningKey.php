<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Support;

use Firebase\JWT\JWT;
use RuntimeException;

/**
 * RSA key pair used to sign ID Tokens in tests, with its JWK Set.
 */
final class SigningKey
{
    public const string KID = 'test-key';

    private static ?self $shared = null;

    /**
     * @param array<array-key, mixed> $details
     */
    private function __construct(
        public readonly string $privateKey,
        private readonly array $details,
    ) {
    }

    /**
     * One key pair for the whole test run: generating RSA keys is slow.
     */
    public static function shared(): self
    {
        return self::$shared ??= self::create();
    }

    public static function create(): self
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($key === false) {
            throw new RuntimeException('The test key could not be generated.');
        }

        $privateKey = '';

        if (!openssl_pkey_export($key, $privateKey) || !is_string($privateKey)) {
            throw new RuntimeException('The test key could not be exported.');
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false) {
            throw new RuntimeException('The test key details could not be read.');
        }

        return new self($privateKey, $details);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function sign(array $payload, string $kid = self::KID): string
    {
        return JWT::encode($payload, $this->privateKey, 'RS256', $kid);
    }

    /**
     * @return array<string, mixed>
     */
    public function jwks(): array
    {
        return ['keys' => [$this->jwk()]];
    }

    /**
     * @return array<string, string>
     */
    public function jwk(): array
    {
        $rsa = $this->details['rsa'] ?? null;

        if (!is_array($rsa) || !is_string($rsa['n'] ?? null) || !is_string($rsa['e'] ?? null)) {
            throw new RuntimeException('The test key is not an RSA key.');
        }

        return [
            'kty' => 'RSA',
            'use' => 'sig',
            'alg' => 'RS256',
            'kid' => self::KID,
            'n' => self::base64Url($rsa['n']),
            'e' => self::base64Url($rsa['e']),
        ];
    }

    public static function atHash(string $accessToken): string
    {
        $digest = hash('sha256', $accessToken, true);

        return self::base64Url(substr($digest, 0, intdiv(strlen($digest), 2)));
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
