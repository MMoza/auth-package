<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use DateTimeImmutable;
use PDO;
use PDOException;
use PDOStatement;
use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Identity\UserStatus;
use PhpAuth\Persistence\Pdo\Mapping\DateTimeCodec;
use PhpAuth\Persistence\Pdo\Mapping\UserMapper;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;

final class PdoUserRepository implements UserRepositoryInterface
{
    private const string COLUMNS = 'id, email, status, created_at, updated_at';

    private const int MYSQL_DUPLICATE_ENTRY = 1062;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByEmail(Email $email): ?User
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE email = :email');
        $statement->execute(['email' => $email->toString()]);

        return $this->fetchUser($statement);
    }

    public function findById(UserId $id): ?User
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id');
        $statement->execute(['id' => UuidCodec::toBinary($id->toString())]);

        return $this->fetchUser($statement);
    }

    public function add(User $user): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (id, email, status, created_at, updated_at)'
            . ' VALUES (:id, :email, :status, :created_at, :updated_at)',
        );

        try {
            $statement->execute(UserMapper::toRow($user));
        } catch (PDOException $exception) {
            if (self::isDuplicateEntry($exception) && $this->findByEmail($user->email()) !== null) {
                throw new DuplicateEmailException('The email address is already registered.', 0, $exception);
            }

            throw $exception;
        }
    }

    public function update(User $user): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET status = :status, updated_at = :updated_at WHERE id = :id',
        );
        $row = UserMapper::toRow($user);
        $statement->execute([
            'id' => $row['id'],
            'status' => $row['status'],
            'updated_at' => $row['updated_at'],
        ]);
    }

    public function purgePendingVerification(DateTimeImmutable $lastRequestBefore): int
    {
        $statement = $this->pdo->prepare(
            'DELETE users FROM users'
            . ' LEFT JOIN email_verification_requests ON email_verification_requests.user_id = users.id'
            . ' WHERE users.status = :status'
            . ' AND COALESCE(email_verification_requests.requested_at, users.created_at) <= :last_request_before',
        );
        $statement->execute([
            'status' => UserStatus::PendingVerification->value,
            'last_request_before' => DateTimeCodec::toDatabase($lastRequestBefore),
        ]);

        return $statement->rowCount();
    }

    private function fetchUser(PDOStatement $statement): ?User
    {
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return UserMapper::toDomain($row);
    }

    private static function isDuplicateEntry(PDOException $exception): bool
    {
        return ($exception->errorInfo[1] ?? null) === self::MYSQL_DUPLICATE_ENTRY;
    }
}
