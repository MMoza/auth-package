<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The application asked for registration with email verification, but it is not
 * configured.
 */
final class EmailVerificationUnavailableException extends RuntimeException
{
}
