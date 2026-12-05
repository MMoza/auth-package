<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use DateTimeImmutable;
use PDO;
use PDOStatement;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Persistence\Pdo\Mapping\DateTimeCodec;
use PhpAuth\Persistence\Pdo\Mapping\SessionMapper;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;

final class PdoSessionRepository implements SessionRepositoryInterface
{
    private const string COLUMNS = 'id, user_id, token_hash, created_at, last_activity_at, expires_at, revoked_at';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(Session $session): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO sessions (id, user_id, token_hash, created_at, last_activity_at, expires_at, revoked_at)'
            . ' VALUES (:id, :user_id, :token_hash, :created_at, :last_activity_at, :expires_at, :revoked_at)',
        );
        $statement->execute(SessionMapper::toRow($session));
    }

    public function findById(SessionId $id): ?Session
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM sessions WHERE id = :id');
        $statement->execute(['id' => UuidCodec::toBinary($id->toString())]);

        return $this->fetchSession($statement);
    }

    public function findByTokenHash(HashedSessionToken $tokenHash): ?Session
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM sessions WHERE token_hash = :token_hash');
        $statement->execute(['token_hash' => $tokenHash->toString()]);

        return $this->fetchSession($statement);
    }

    public function update(Session $session): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE sessions SET last_activity_at = :last_activity_at, revoked_at = :revoked_at WHERE id = :id',
        );
        $statement->execute([
            'last_activity_at' => DateTimeCodec::toDatabase($session->lastActivityAt()),
            'revoked_at' => $session->revokedAt() === null
                ? null
                : DateTimeCodec::toDatabase($session->revokedAt()),
            'id' => UuidCodec::toBinary($session->id()->toString()),
        ]);
    }

    public function revokeAllForUser(UserId $userId, DateTimeImmutable $now): int
    {
        $statement = $this->pdo->prepare(
            'UPDATE sessions SET revoked_at = :revoked_at WHERE user_id = :user_id AND revoked_at IS NULL',
        );
        $statement->execute([
            'revoked_at' => DateTimeCodec::toDatabase($now),
            'user_id' => UuidCodec::toBinary($userId->toString()),
        ]);

        return $statement->rowCount();
    }

    public function purge(DateTimeImmutable $now, SessionExpirationPolicy $policy): int
    {
        $idleThreshold = $now->modify('-' . $policy->idleTimeoutSeconds() . ' seconds');

        $statement = $this->pdo->prepare(
            'DELETE FROM sessions'
            . ' WHERE revoked_at IS NOT NULL OR expires_at <= :now OR last_activity_at <= :idle_threshold',
        );
        $statement->execute([
            'now' => DateTimeCodec::toDatabase($now),
            'idle_threshold' => DateTimeCodec::toDatabase($idleThreshold),
        ]);

        return $statement->rowCount();
    }

    private function fetchSession(PDOStatement $statement): ?Session
    {
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return SessionMapper::toDomain($row);
    }
}
