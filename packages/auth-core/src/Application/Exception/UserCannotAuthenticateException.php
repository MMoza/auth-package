<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The password is correct but the user is not allowed to authenticate, for
 * example because the account is disabled.
 */
final class UserCannotAuthenticateException extends RuntimeException
{
}
