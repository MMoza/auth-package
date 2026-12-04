<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The user does not exist.
 */
final class UserNotFoundException extends RuntimeException
{
}
