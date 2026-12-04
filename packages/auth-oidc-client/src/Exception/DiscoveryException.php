<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The discovery document could not be fetched, or it does not describe the
 * configured provider.
 */
final class DiscoveryException extends OidcException
{
}
