<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The account already has a local password, so there is nothing to set up.
 */
final class PasswordAlreadySetException extends OidcException
{
}
