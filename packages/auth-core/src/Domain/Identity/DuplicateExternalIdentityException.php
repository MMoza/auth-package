<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use RuntimeException;

/**
 * The pair of provider and subject is already linked to a local user.
 *
 * The persistence adapter must translate a unique constraint violation into
 * this exception.
 */
final class DuplicateExternalIdentityException extends RuntimeException
{
}
