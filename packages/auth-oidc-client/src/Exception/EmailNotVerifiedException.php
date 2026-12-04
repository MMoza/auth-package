<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Exception;

/**
 * The provider authenticated the subject, but it did not assert a verified
 * email address, so no local account can be provisioned.
 */
final class EmailNotVerifiedException extends OidcException
{
}
