<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The account has no identity linked for the given provider.
 */
final class ExternalIdentityNotFoundException extends OidcException
{
}
