<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

use InvalidArgumentException;

/**
 * The password reset token is malformed, unknown, expired or already used.
 */
final class InvalidPasswordResetTokenException extends InvalidArgumentException
{
}
