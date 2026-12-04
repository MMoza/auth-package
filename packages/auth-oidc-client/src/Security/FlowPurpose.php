<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Security;

/**
 * What an authorization flow is for.
 *
 * Only authentication creates a session by itself. Linking an identity and
 * setting a password are bound to an account that is already authenticated.
 */
enum FlowPurpose: string
{
    case Authenticate = 'authenticate';
    case Link = 'link';
    case SetPassword = 'set-password';

    public function requiresAccount(): bool
    {
        return $this !== self::Authenticate;
    }

    /**
     * Whether the provider must authenticate the user again.
     */
    public function requiresFreshProviderAuthentication(): bool
    {
        return $this === self::SetPassword;
    }
}
