<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

/**
 * Plain text password, used only while a registration is being processed.
 *
 * It is never persisted and never becomes part of an entity. The policy
 * (ADR 0011) is a minimum of 8 characters, counted as UTF-8 characters, and a
 * maximum of 4096 bytes. There are no composition rules.
 */
final readonly class PlainPassword
{
    public const int MIN_LENGTH = 8;
    public const int MAX_LENGTH = 4096;

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (strlen($value) > self::MAX_LENGTH) {
            throw new InvalidPasswordException('The password must not exceed 4096 bytes.');
        }

        $characters = preg_match_all('/./us', $value);

        if ($characters === false) {
            throw new InvalidPasswordException('The password must be valid UTF-8.');
        }

        if ($characters < self::MIN_LENGTH) {
            throw new InvalidPasswordException('The password must have at least 8 characters.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '[redacted]'];
    }
}
