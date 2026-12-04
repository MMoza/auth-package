<?php

declare(strict_types=1);

namespace PhpAuth\Core\Application\Exception;

use RuntimeException;

/**
 * The rate limit for the given key has been exceeded.
 */
final class TooManyAttemptsException extends RuntimeException
{
}
