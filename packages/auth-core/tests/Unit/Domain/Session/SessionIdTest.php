<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Session;

use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Shared\InvalidUuidV7Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SessionId::class)]
final class SessionIdTest extends TestCase
{
    private const string VALID = '0193a5f0-0000-7000-8000-000000000010';

    public function testKeepsCanonicalValue(): void
    {
        self::assertSame(self::VALID, SessionId::fromString(self::VALID)->toString());
    }

    public function testEquality(): void
    {
        self::assertTrue(SessionId::fromString(self::VALID)->equals(SessionId::fromString(self::VALID)));
        self::assertFalse(SessionId::fromString(self::VALID)->equals(SessionId::fromString('0193a5f0-0000-7000-8000-000000000011')));
    }

    public function testRejectsValueThatIsNotUuidV7(): void
    {
        $this->expectException(InvalidUuidV7Exception::class);

        SessionId::fromString('0193a5f0-0000-7000-c000-000000000010');
    }
}
