<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\CompleteOidcLogin;

use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;

/**
 * The external identity is valid, but a local account already uses its email
 * address. Accounts are never linked by email (ADR 0016): the user must
 * authenticate locally and link explicitly.
 */
final readonly class LinkingRequired implements CompleteOidcLoginResult
{
    public function __construct(
        public ProviderId $providerId,
        public ExternalSubject $subject,
        public Email $email,
    ) {
    }
}
