<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use DateTimeImmutable;
use PhpAuth\Core\Contracts\Persistence\EmailVerificationRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\UserId;

final class InMemoryEmailVerificationRequestRepository implements EmailVerificationRequestRepositoryInterface
{
    /** @var array<string, EmailVerificationRequest> */
    private array $requests = [];

    public function add(EmailVerificationRequest $request): void
    {
        $this->requests[$request->userId()->toString()] = $request;
    }

    public function findByTokenHash(HashedEmailVerificationToken $tokenHash): ?EmailVerificationRequest
    {
        foreach ($this->requests as $request) {
            if ($request->tokenHash()->equals($tokenHash)) {
                return $request;
            }
        }

        return null;
    }

    public function remove(EmailVerificationRequest $request): void
    {
        unset($this->requests[$request->userId()->toString()]);
    }

    /**
     * @return list<EmailVerificationRequest>
     */
    public function all(): array
    {
        return array_values($this->requests);
    }

    public function lastRequestedAtFor(UserId $userId): ?DateTimeImmutable
    {
        return ($this->requests[$userId->toString()] ?? null)?->requestedAt();
    }
}
