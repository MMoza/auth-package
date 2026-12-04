<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;
use ValueError;

final class ExternalIdentityMapper
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function toDomain(array $row): ExternalIdentity
    {
        $values = new Row($row);

        try {
            return ExternalIdentity::reconstitute(
                UserId::fromString($values->uuid('user_id')),
                ProviderId::fromString($values->string('provider_id')),
                ExternalSubject::fromString($values->string('subject')),
                $values->dateTime('created_at'),
            );
        } catch (InvalidArgumentException | ValueError $exception) {
            throw new MappingException('The external identity row could not be mapped.', 0, $exception);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function toRow(ExternalIdentity $identity): array
    {
        return [
            'user_id' => UuidCodec::toBinary($identity->userId()->toString()),
            'provider_id' => $identity->providerId()->toString(),
            'subject' => $identity->subject()->toString(),
            'created_at' => DateTimeCodec::toDatabase($identity->createdAt()),
        ];
    }
}
