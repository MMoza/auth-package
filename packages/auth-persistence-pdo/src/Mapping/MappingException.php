<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use RuntimeException;

/**
 * A database row could not be mapped to the domain, or the domain could not be
 * mapped to a row.
 */
final class MappingException extends RuntimeException
{
}
