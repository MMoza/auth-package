<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The state that travels between the authorization request and the callback is
 * missing, malformed, expired, forged or does not belong to this callback.
 */
final class InvalidAuthorizationStateException extends OidcException
{
}
