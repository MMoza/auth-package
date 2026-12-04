<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The ID Token is not acceptable: the signature, the algorithm, the issuer, the
 * audience, the nonce, the times or the claims are not valid.
 */
final class IdTokenValidationException extends OidcException
{
}
