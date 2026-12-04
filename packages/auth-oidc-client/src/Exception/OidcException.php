<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

use RuntimeException;

/**
 * Base class of every failure of the OpenID Connect client.
 */
abstract class OidcException extends RuntimeException
{
}
