<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The session does not exist, or it does not belong to the given user.
 */
final class SessionNotFoundException extends RuntimeException
{
}
