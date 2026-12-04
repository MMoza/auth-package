<?php

declare(strict_types=1);

namespace PhpAuth\Core\Domain\Identity;

use DateTimeImmutable;

/**
 * Link between a local user and an identity validated by an external provider.
 *
 * The pair of provider and subject identifies the external identity, and it is
 * unique: the same provider subject can only belong to one local user.
 */
final readonly class ExternalIdentity
{
    private function __construct(
        private UserId $userId,
        private ProviderId $providerId,
        private ExternalSubject $subject,
        private DateTimeImmutable $createdAt,
    ) {
    }

    public static function link(
        UserId $userId,
        ProviderId $providerId,
        ExternalSubject $subject,
        DateTimeImmutable $now,
    ): self {
        return new self($userId, $providerId, $subject, $now);
    }

    /**
     * Rebuilds a link from persisted data.
     */
    public static function reconstitute(
        UserId $userId,
        ProviderId $providerId,
        ExternalSubject $subject,
        DateTimeImmutable $createdAt,
    ): self {
        return new self($userId, $providerId, $subject, $createdAt);
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function providerId(): ProviderId
    {
        return $this->providerId;
    }

    public function subject(): ExternalSubject
    {
        return $this->subject;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function belongsTo(UserId $userId): bool
    {
        return $this->userId->equals($userId);
    }
}
