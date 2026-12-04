<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use PDO;
use PDOException;
use PhpAuth\Core\Contracts\Persistence\ExternalIdentityRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateExternalIdentityException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Persistence\Pdo\Mapping\ExternalIdentityMapper;
use PhpAuth\Persistence\Pdo\Mapping\MappingException;
use PhpAuth\Persistence\Pdo\Mapping\UuidCodec;

final class PdoExternalIdentityRepository implements ExternalIdentityRepositoryInterface
{
    private const string COLUMNS = 'user_id, provider_id, subject, created_at';

    private const int MYSQL_DUPLICATE_ENTRY = 1062;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByProviderAndSubject(ProviderId $providerId, ExternalSubject $subject): ?ExternalIdentity
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM external_identities'
            . ' WHERE provider_id = :provider_id AND subject = :subject',
        );
        $statement->execute([
            'provider_id' => $providerId->toString(),
            'subject' => $subject->toString(),
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return ExternalIdentityMapper::toDomain($row);
    }

    public function findByUserId(UserId $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM external_identities WHERE user_id = :user_id',
        );
        $statement->execute(['user_id' => UuidCodec::toBinary($userId->toString())]);

        $identities = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!is_array($row)) {
                throw new MappingException('The external identity row could not be fetched.');
            }

            $identities[] = ExternalIdentityMapper::toDomain($row);
        }

        return $identities;
    }

    public function add(ExternalIdentity $identity): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO external_identities (user_id, provider_id, subject, created_at)'
            . ' VALUES (:user_id, :provider_id, :subject, :created_at)',
        );

        try {
            $statement->execute(ExternalIdentityMapper::toRow($identity));
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === self::MYSQL_DUPLICATE_ENTRY) {
                throw new DuplicateExternalIdentityException('The external identity is already linked.', 0, $exception);
            }

            throw $exception;
        }
    }

    public function remove(ExternalIdentity $identity): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM external_identities WHERE provider_id = :provider_id AND subject = :subject',
        );
        $statement->execute([
            'provider_id' => $identity->providerId()->toString(),
            'subject' => $identity->subject()->toString(),
        ]);
    }
}
