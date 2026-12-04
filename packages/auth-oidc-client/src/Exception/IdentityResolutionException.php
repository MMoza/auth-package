<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The external identity could not be resolved to a local user: the stored data
 * is inconsistent, or a concurrent change could not be reconciled.
 */
final class IdentityResolutionException extends OidcException
{
}
