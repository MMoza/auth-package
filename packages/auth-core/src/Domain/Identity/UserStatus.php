<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

/**
 * Lifecycle state of a local user identity (ADR 0006).
 */
enum UserStatus: string
{
    case Active = 'active';
    case Disabled = 'disabled';

    public function canAuthenticate(): bool
    {
        return $this === self::Active;
    }
}
