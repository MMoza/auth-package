<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use DateTimeImmutable;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use RuntimeException;
use Throwable;

final class InMemorySessionRepository implements SessionRepositoryInterface
{
    /** @var array<string, Session> */
    private array $sessions = [];

    private ?Throwable $revokeAllFailure = null;

    public function __construct(private readonly OperationLog $log)
    {
    }

    public function add(Session $session): void
    {
        $this->log->record('sessions.add');

        foreach ($this->sessions as $existing) {
            if ($existing->tokenHash()->equals($session->tokenHash())) {
                throw new RuntimeException('The session token hash is already stored.');
            }
        }

        $this->sessions[$session->id()->toString()] = $session;
    }

    public function findById(SessionId $id): ?Session
    {
        $this->log->record('sessions.findById');

        return $this->sessions[$id->toString()] ?? null;
    }

    public function findByTokenHash(HashedSessionToken $tokenHash): ?Session
    {
        $this->log->record('sessions.findByTokenHash');

        foreach ($this->sessions as $session) {
            if ($session->tokenHash()->equals($tokenHash)) {
                return $session;
            }
        }

        return null;
    }

    public function update(Session $session): void
    {
        $this->log->record('sessions.update');

        $this->sessions[$session->id()->toString()] = $session;
    }

    public function revokeAllForUser(UserId $userId, DateTimeImmutable $now): int
    {
        $this->log->record('sessions.revokeAllForUser');

        if ($this->revokeAllFailure !== null) {
            $failure = $this->revokeAllFailure;
            $this->revokeAllFailure = null;

            throw $failure;
        }

        $revoked = 0;

        foreach ($this->sessions as $session) {
            if ($session->userId()->equals($userId) && !$session->isRevoked()) {
                $session->revoke($now);
                $revoked++;
            }
        }

        return $revoked;
    }

    /**
     * Makes the next call to revokeAllForUser() fail.
     */
    public function failNextRevokeAllWith(Throwable $failure): void
    {
        $this->revokeAllFailure = $failure;
    }

    public function purge(DateTimeImmutable $now, SessionExpirationPolicy $policy): int
    {
        $deleted = 0;

        foreach ($this->sessions as $key => $session) {
            if (!$session->isValidAt($now, $policy)) {
                unset($this->sessions[$key]);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * @return list<Session>
     */
    public function all(): array
    {
        return array_values($this->sessions);
    }
}
