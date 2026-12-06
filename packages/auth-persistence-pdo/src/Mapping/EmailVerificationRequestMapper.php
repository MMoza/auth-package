<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Mapping;

use InvalidArgumentException;
use PhpAuth\Core\Domain\Identity\EmailVerificationRequest;
use PhpAuth\Core\Domain\Identity\HashedEmailVerificationToken;
use PhpAuth\Core\Domain\Identity\UserId;
use ValueError;

final class EmailVerificationRequestMapper
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function toDomain(array $row): EmailVerificationRequest
    {
        $values = new Row($row);

        try {
            return EmailVerificationRequest::reconstitute(
                UserId::fromString($values->uuid('user_id')),
                HashedEmailVerificationToken::fromString($values->string('token_hash')),
                $values->dateTime('requested_at'),
                $values->dateTime('expires_at'),
            );
        } catch (InvalidArgumentException | ValueError $exception) {
            throw new MappingException('The email verification request row could not be mapped.', 0, $exception);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function toRow(EmailVerificationRequest $request): array
    {
        return [
            'user_id' => UuidCodec::toBinary($request->userId()->toString()),
            'token_hash' => $request->tokenHash()->toString(),
            'requested_at' => DateTimeCodec::toDatabase($request->requestedAt()),
            'expires_at' => DateTimeCodec::toDatabase($request->expiresAt()),
        ];
    }
}
