<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use DateTimeImmutable;
use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;

final class InMemoryPasswordResetRequestRepository implements PasswordResetRequestRepositoryInterface
{
    /** @var array<string, PasswordResetRequest> */
    private array $requests = [];

    public function add(PasswordResetRequest $request): void
    {
        $this->requests[$request->userId()->toString()] = $request;
    }

    public function findByTokenHash(HashedPasswordResetToken $tokenHash): ?PasswordResetRequest
    {
        foreach ($this->requests as $request) {
            if ($request->tokenHash()->equals($tokenHash)) {
                return $request;
            }
        }

        return null;
    }

    public function remove(PasswordResetRequest $request): void
    {
        unset($this->requests[$request->userId()->toString()]);
    }

    public function purgeExpired(DateTimeImmutable $now): int
    {
        $deleted = 0;

        foreach ($this->requests as $key => $request) {
            if ($request->isExpiredAt($now)) {
                unset($this->requests[$key]);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * @return list<PasswordResetRequest>
     */
    public function all(): array
    {
        return array_values($this->requests);
    }
}
