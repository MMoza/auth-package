<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use PDO;
use PhpAuth\Core\Contracts\Persistence\EmailVerificationRequestRepositoryInterface;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Persistence\Pdo\Mapping\EmailVerificationRequestMapper;

final class PdoEmailVerificationRequestRepository implements EmailVerificationRequestRepositoryInterface
{
    private const string COLUMNS = 'user_id, token_hash, requested_at, expires_at';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(EmailVerificationRequest $request): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO email_verification_requests (user_id, token_hash, requested_at, expires_at)'
            . ' VALUES (:user_id, :token_hash, :requested_at, :expires_at) AS new'
            . ' ON DUPLICATE KEY UPDATE'
            . ' token_hash = new.token_hash, requested_at = new.requested_at, expires_at = new.expires_at',
        );
        $statement->execute(EmailVerificationRequestMapper::toRow($request));
    }

    public function findByTokenHash(HashedEmailVerificationToken $tokenHash): ?EmailVerificationRequest
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM email_verification_requests WHERE token_hash = :token_hash',
        );
        $statement->execute(['token_hash' => $tokenHash->toString()]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return EmailVerificationRequestMapper::toDomain($row);
    }

    public function remove(EmailVerificationRequest $request): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM email_verification_requests WHERE user_id = :user_id',
        );
        $statement->execute(['user_id' => EmailVerificationRequestMapper::toRow($request)['user_id']]);
    }
}
