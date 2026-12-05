<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Lifetime of a password reset request.
 */
final readonly class PasswordResetPolicy
{
    public const int DEFAULT_TTL_SECONDS = 1800;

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
            throw new InvalidArgumentException('The password reset token must live at least one second.');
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
