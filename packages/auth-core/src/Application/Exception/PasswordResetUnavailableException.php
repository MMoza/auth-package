<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The application asked for a password reset, but no sender is configured.
 */
final class PasswordResetUnavailableException extends RuntimeException
{
}
