<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use DateTimeImmutable;
use PDO;
use PhpAuth\Core\Contracts\Persistence\PasswordResetRequestRepositoryInterface;
use PhpAuth\Core\Domain\Credentials\HashedPasswordResetToken;
use PhpAuth\Core\Domain\Credentials\PasswordResetRequest;
use PhpAuth\Persistence\Pdo\Mapping\DateTimeCodec;
use PhpAuth\Persistence\Pdo\Mapping\PasswordResetRequestMapper;

final class PdoPasswordResetRequestRepository implements PasswordResetRequestRepositoryInterface
{
    private const string COLUMNS = 'user_id, token_hash, requested_at, expires_at';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(PasswordResetRequest $request): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO password_reset_requests (user_id, token_hash, requested_at, expires_at)'
            . ' VALUES (:user_id, :token_hash, :requested_at, :expires_at) AS new'
            . ' ON DUPLICATE KEY UPDATE'
            . ' token_hash = new.token_hash, requested_at = new.requested_at, expires_at = new.expires_at',
        );
        $statement->execute(PasswordResetRequestMapper::toRow($request));
    }

    public function findByTokenHash(HashedPasswordResetToken $tokenHash): ?PasswordResetRequest
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM password_reset_requests WHERE token_hash = :token_hash',
        );
        $statement->execute(['token_hash' => $tokenHash->toString()]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return PasswordResetRequestMapper::toDomain($row);
    }

    public function remove(PasswordResetRequest $request): void
    {
        $statement = $this->pdo->prepare('DELETE FROM password_reset_requests WHERE user_id = :user_id');
        $statement->execute(['user_id' => PasswordResetRequestMapper::toRow($request)['user_id']]);
    }

    public function purgeExpired(DateTimeImmutable $now): int
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM password_reset_requests WHERE expires_at <= :now',
        );
        $statement->execute(['now' => DateTimeCodec::toDatabase($now)]);

        return $statement->rowCount();
    }
}
