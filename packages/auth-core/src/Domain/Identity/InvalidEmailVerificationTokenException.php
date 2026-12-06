<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use InvalidArgumentException;

/**
 * The email verification token is malformed, unknown, expired or already used.
 */
final class InvalidEmailVerificationTokenException extends InvalidArgumentException
{
}
