<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

/**
 * Stable identifier of a user inside an external provider: the "sub" claim of
 * an ID Token.
 *
 * The subject is case sensitive and opaque. The email address is never used as
 * the subject.
 */
final readonly class ExternalSubject
{
    public const int MAX_LENGTH = 255;

    private const string CONTROL_CHARACTERS = '/[\x00-\x1F\x7F]/';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if ($value === '' || strlen($value) > self::MAX_LENGTH) {
            throw new InvalidExternalSubjectException('The subject must not be empty and must not exceed 255 bytes.');
        }

        if (preg_match(self::CONTROL_CHARACTERS, $value) === 1) {
            throw new InvalidExternalSubjectException('The subject must not contain control characters.');
        }

        return new self($value);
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
