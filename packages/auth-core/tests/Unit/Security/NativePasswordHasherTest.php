<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Unit\Security;

use PhpAuth\Core\Domain\Credentials\HashedPassword;
use PhpAuth\Core\Security\NativePasswordHasher;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NativePasswordHasher::class)]
final class NativePasswordHasherTest extends TestCase
{
    private const string PASSWORD = 'correct horse battery staple';

    public function testVerifiesItsOwnHash(): void
    {
        $hasher = new NativePasswordHasher();

        $hash = $hasher->hash(self::PASSWORD);

        self::assertTrue($hasher->verify(self::PASSWORD, $hash));
    }

    public function testRejectsWrongPassword(): void
    {
        $hasher = new NativePasswordHasher();

        $hash = $hasher->hash(self::PASSWORD);

        self::assertFalse($hasher->verify('wrong password', $hash));
    }

    public function testHashDoesNotContainThePassword(): void
    {
        $hash = (new NativePasswordHasher())->hash(self::PASSWORD);

        self::assertStringNotContainsString(self::PASSWORD, $hash->toString());
    }

    public function testHashesAreSalted(): void
    {
        $hasher = new NativePasswordHasher();

        self::assertFalse($hasher->hash(self::PASSWORD)->equals($hasher->hash(self::PASSWORD)));
    }

    public function testOwnHashDoesNotNeedRehash(): void
    {
        $hasher = new NativePasswordHasher();

        self::assertFalse($hasher->needsRehash($hasher->hash(self::PASSWORD)));
    }

    public function testHashWithOtherParametersNeedsRehash(): void
    {
        $hasher = new NativePasswordHasher();
        $outdated = HashedPassword::fromString(password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]));

        self::assertTrue($hasher->needsRehash($outdated));
    }

    public function testUsesArgon2idWhenAvailable(): void
    {
        if (!in_array('argon2id', password_algos(), true)) {
            self::markTestSkipped('Argon2id is not available in this runtime.');
        }

        $hash = (new NativePasswordHasher())->hash(self::PASSWORD);

        self::assertStringStartsWith('$argon2id$', $hash->toString());
    }
}
