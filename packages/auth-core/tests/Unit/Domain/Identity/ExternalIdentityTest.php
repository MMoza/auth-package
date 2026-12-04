<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Identity;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Domain\Identity\ExternalIdentity;
use PhpAuth\Core\Domain\Identity\ExternalSubject;
use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Core\Domain\Identity\UserId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExternalIdentity::class)]
final class ExternalIdentityTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-04 10:00:00', new DateTimeZone('UTC'));
    }

    public function testLinkKeepsEveryValue(): void
    {
        $identity = $this->link();

        self::assertTrue($identity->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertTrue($identity->providerId()->equals(ProviderId::fromString('google')));
        self::assertTrue($identity->subject()->equals(ExternalSubject::fromString('1092837465')));
        self::assertSame($this->now, $identity->createdAt());
    }

    public function testBelongsToTheLinkedUser(): void
    {
        $identity = $this->link();

        self::assertTrue($identity->belongsTo(UserId::fromString(self::USER_ID)));
        self::assertFalse($identity->belongsTo(UserId::fromString(self::OTHER_USER_ID)));
    }

    public function testReconstituteKeepsEveryValue(): void
    {
        $identity = ExternalIdentity::reconstitute(
            UserId::fromString(self::USER_ID),
            ProviderId::fromString('google'),
            ExternalSubject::fromString('1092837465'),
            $this->now,
        );

        self::assertTrue($identity->userId()->equals(UserId::fromString(self::USER_ID)));
        self::assertSame($this->now, $identity->createdAt());
    }

    private function link(): ExternalIdentity
    {
        return ExternalIdentity::link(
            UserId::fromString(self::USER_ID),
            ProviderId::fromString('google'),
            ExternalSubject::fromString('1092837465'),
            $this->now,
        );
    }
}
