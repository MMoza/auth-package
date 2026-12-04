<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The provider authenticated the user too long ago for this operation, which
 * needs a fresh authentication.
 */
final class FreshAuthenticationRequiredException extends OidcException
{
}
