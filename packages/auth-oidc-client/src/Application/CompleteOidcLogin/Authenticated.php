<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Application\CompleteOidcLogin;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\SessionToken;

/**
 * The external identity was resolved and a local session was created.
 */
final readonly class Authenticated implements CompleteOidcLoginResult
{
    public function __construct(
        public SessionToken $token,
        public DateTimeImmutable $expiresAt,
        public UserId $userId,
    ) {
    }
}
