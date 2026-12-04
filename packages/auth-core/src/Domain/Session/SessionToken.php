<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Session;

/**
 * Opaque session token in plain text.
 *
 * The token is the base64url encoding, without padding, of 32 cryptographically
 * secure random bytes: 43 characters and 256 bits of entropy. The format is
 * validated so that arbitrary or oversized input is rejected before it is
 * hashed or looked up.
 *
 * Only the session creator receives this value. It is never persisted and never
 * included in exception messages.
 */
final readonly class SessionToken
{
    private const string PATTERN = '/^[A-Za-z0-9_-]{43}\z/';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidSessionTokenException('The session token is not a valid 43 character base64url value.');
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
