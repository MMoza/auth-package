<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Session;

/**
 * Hash of a session token, as stored in persistence.
 *
 * The hash is the lowercase hexadecimal SHA-256 digest of the plain token
 * (ADR 0007). SHA-256 is enough because the token already carries 256 bits of
 * entropy.
 */
final readonly class HashedSessionToken
{
    private const string PATTERN = '/^[0-9a-f]{64}\z/';

    private function __construct(private string $value)
    {
    }

    public static function fromToken(SessionToken $token): self
    {
        return self::fromString(hash('sha256', $token->toString()));
    }

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidSessionTokenException('The session token hash is not a valid lowercase hexadecimal SHA-256 digest.');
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
