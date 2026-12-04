<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The external identity is already linked to another local account.
 */
final class ExternalIdentityAlreadyLinkedException extends OidcException
{
}
