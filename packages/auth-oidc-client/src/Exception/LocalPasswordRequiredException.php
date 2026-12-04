<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The operation needs a local password, and the account does not have one.
 */
final class LocalPasswordRequiredException extends OidcException
{
}
