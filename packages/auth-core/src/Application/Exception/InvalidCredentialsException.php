<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The email address or the password is not valid.
 *
 * The same exception is used whether the email does not exist, the password is
 * wrong or the user has no local credential, so that it does not reveal which
 * of the three happened (ADR 0010).
 */
final class InvalidCredentialsException extends RuntimeException
{
}
