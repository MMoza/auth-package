<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Domain\Credentials;

use PhpAuth\Core\Domain\Credentials\CredentialId;
use PhpAuth\Core\Domain\Shared\InvalidUuidV7Exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CredentialId::class)]
final class CredentialIdTest extends TestCase
{
    private const string VALID = '0193a5f0-0000-7000-8000-000000000002';

    public function testKeepsCanonicalValue(): void
    {
        self::assertSame(self::VALID, CredentialId::fromString(self::VALID)->toString());
    }

    public function testEquality(): void
    {
        self::assertTrue(CredentialId::fromString(self::VALID)->equals(CredentialId::fromString(self::VALID)));
        self::assertFalse(CredentialId::fromString(self::VALID)->equals(CredentialId::fromString('0193a5f0-0000-7000-8000-000000000003')));
    }

    public function testRejectsValueThatIsNotUuidV7(): void
    {
        $this->expectException(InvalidUuidV7Exception::class);

        CredentialId::fromString('not-a-uuid');
    }
}
