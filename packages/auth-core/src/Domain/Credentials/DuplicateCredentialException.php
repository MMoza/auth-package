<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Credentials;

use RuntimeException;

/**
 * The user already has a local credential.
 *
 * The persistence adapter must translate a unique constraint violation on the
 * user into this exception.
 */
final class DuplicateCredentialException extends RuntimeException
{
}
