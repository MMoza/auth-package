<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The proof that allows setting a local password is missing, forged, expired
 * or belongs to another account.
 */
final class InvalidPasswordSetupProofException extends OidcException
{
}
