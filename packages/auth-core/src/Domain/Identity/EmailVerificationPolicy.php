<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Lifetime of an email verification request.
 */
final readonly class EmailVerificationPolicy
{
    public const int DEFAULT_TTL_SECONDS = 86400;

    private function __construct(private int $ttlSeconds)
    {
    }

    public static function default(): self
    {
        return new self(self::DEFAULT_TTL_SECONDS);
    }

    public static function create(int $ttlSeconds): self
    {
        if ($ttlSeconds < 1) {
            throw new InvalidArgumentException('The email verification token must live at least one second.');
        }

        return new self($ttlSeconds);
    }

    public function ttlSeconds(): int
    {
        return $this->ttlSeconds;
    }

    public function expiresAt(DateTimeImmutable $requestedAt): DateTimeImmutable
    {
        return $requestedAt->add(new DateInterval('PT' . $this->ttlSeconds . 'S'));
    }
}
