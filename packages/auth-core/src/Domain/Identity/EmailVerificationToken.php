<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

/**
 * Plain text token that verifies an email address.
 *
 * It is the base64url encoding, without padding, of 32 cryptographically
 * secure random bytes: 43 characters and 256 bits of entropy. Only the hash is
 * stored, and the token is never included in exception messages.
 */
final readonly class EmailVerificationToken
{
    private const int BYTES = 32;

    private const string PATTERN = '/^[A-Za-z0-9_-]{43}\z/';

    private function __construct(private string $value)
    {
    }

    public static function generate(): self
    {
        $encoded = rtrim(strtr(base64_encode(random_bytes(self::BYTES)), '+/', '-_'), '=');

        return self::fromString($encoded);
    }

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidEmailVerificationTokenException('The email verification token is not valid.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return hash_equals($this->value, $other->value);
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '[redacted]'];
    }
}
