<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use PDO;
use PDOException;
use PhpAuth\Core\Contracts\Persistence\CredentialRepositoryInterface;
use PhpAuth\Core\Domain\Credentials\Credential;
use PhpAuth\Core\Domain\Credentials\DuplicateCredentialException;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\Mapping\CredentialMapper;
use PhpAuth\Persistence\Pdo\Mapping\DateTimeCodec;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;

final class PdoCredentialRepository implements CredentialRepositoryInterface
{
    private const string COLUMNS = 'id, user_id, password_hash, created_at, updated_at';

    private const int MYSQL_DUPLICATE_ENTRY = 1062;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByUserId(UserId $userId): ?Credential
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM credentials WHERE user_id = :user_id');
        $statement->execute(['user_id' => UuidCodec::toBinary($userId->toString())]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return CredentialMapper::toDomain($row);
    }

    public function add(Credential $credential): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO credentials (id, user_id, password_hash, created_at, updated_at)'
            . ' VALUES (:id, :user_id, :password_hash, :created_at, :updated_at)',
        );

        try {
            $statement->execute(CredentialMapper::toRow($credential));
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === self::MYSQL_DUPLICATE_ENTRY) {
                throw new DuplicateCredentialException('The user already has a local credential.', 0, $exception);
            }

            throw $exception;
        }
    }

    public function update(Credential $credential): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE credentials SET password_hash = :password_hash, updated_at = :updated_at WHERE id = :id',
        );
        $statement->execute([
            'password_hash' => $credential->passwordHash()->toString(),
            'updated_at' => DateTimeCodec::toDatabase($credential->updatedAt()),
            'id' => UuidCodec::toBinary($credential->id()->toString()),
        ]);
    }
}
