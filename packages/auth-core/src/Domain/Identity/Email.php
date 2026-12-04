<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

/**
 * Email address of a local user identity.
 *
 * Normalization policy (ADR 0006): surrounding whitespace is trimmed and the
 * whole address is lowercased. Uniqueness and comparison always apply to the
 * normalized value. Only ASCII addresses are accepted; IDN domains are not
 * supported yet.
 */
final readonly class Email
{
    public const int MAX_LENGTH = 254;

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalized = strtolower(trim($value));

        if ($normalized === '' || strlen($normalized) > self::MAX_LENGTH) {
            throw new InvalidEmailException('The email address must not be empty and must not exceed 254 characters.');
        }

        if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidEmailException('The email address is not valid.');
        }

        return new self($normalized);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
