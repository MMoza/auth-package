<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The instance requires registration with email verification, so the account
 * cannot be created directly with a password.
 */
final class RegistrationRequiresVerificationException extends RuntimeException
{
}
