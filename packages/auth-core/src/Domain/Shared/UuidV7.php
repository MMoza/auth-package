<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Shared;

/**
 * Canonical representation of a UUID version 7 identifier (RFC 9562).
 *
 * The value is always stored in lowercase canonical form: 8-4-4-4-12 hexadecimal
 * groups, version nibble 7 and RFC variant bits 10.
 */
final readonly class UuidV7
{
    private const string PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalized = strtolower($value);

        if (preg_match(self::PATTERN, $normalized) !== 1) {
            throw new InvalidUuidV7Exception('The value is not a UUID v7 in canonical form.');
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
}
