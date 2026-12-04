<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use RuntimeException;

/**
 * The email address is already registered.
 *
 * The persistence adapter must translate a unique constraint violation into
 * this exception. Consumers must not turn it into a message that confirms the
 * existence of the address (ADR 0010).
 */
final class DuplicateEmailException extends RuntimeException
{
}
