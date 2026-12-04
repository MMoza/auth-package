<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Token;

use DateTimeImmutable;
use PhpAuth\Core\Domain\Identity\ExternalSubject;

/**
 * The claims of an ID Token that have already been validated.
 */
final readonly class IdTokenClaims
{
    /**
     * @param list<string> $audiences
     */
    public function __construct(
        public string $issuer,
        public ExternalSubject $subject,
        public array $audiences,
        public ?string $authorizedParty,
        public DateTimeImmutable $expiresAt,
        public DateTimeImmutable $issuedAt,
        public ?DateTimeImmutable $notBefore,
        public ?DateTimeImmutable $authenticatedAt,
        public ?string $email,
        public bool $emailVerified,
    ) {
    }
}
