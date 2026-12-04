<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Security;

use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Oidc\Exception\InvalidPasswordSetupProofException;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;
use PhpAuth\Oidc\Security\SignedPasswordSetupProof;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SignedPasswordSetupProof::class)]
final class SignedPasswordSetupProofTest extends TestCase
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';

    private SignedPasswordSetupProof $proofs;

    protected function setUp(): void
    {
        $this->proofs = new SignedPasswordSetupProof(str_repeat('s', 32), 300);
    }

    public function testAcceptsItsOwnProof(): void
    {
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), TestProvider::now());

        $this->proofs->verify($proof, UserId::fromString(self::USER_ID), TestProvider::now()->modify('+299 seconds'));

        self::assertNotSame('', $proof);
    }

    public function testRejectsAProofOfAnotherAccount(): void
    {
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), TestProvider::now());

        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->proofs->verify($proof, UserId::fromString(self::OTHER_USER_ID), TestProvider::now());
    }

    public function testRejectsAnExpiredProof(): void
    {
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), TestProvider::now());

        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->proofs->verify($proof, UserId::fromString(self::USER_ID), TestProvider::now()->modify('+300 seconds'));
    }

    public function testRejectsATamperedProof(): void
    {
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), TestProvider::now());
        [$payload, $signature] = explode('.', $proof);
        $last = substr($signature, -1);

        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->proofs->verify(
            $payload . '.' . substr($signature, 0, -1) . ($last === 'A' ? 'B' : 'A'),
            UserId::fromString(self::USER_ID),
            TestProvider::now(),
        );
    }

    public function testRejectsAProofSignedWithAnotherSecret(): void
    {
        $proof = $this->proofs->issue(UserId::fromString(self::USER_ID), TestProvider::now());
        $other = new SignedPasswordSetupProof(str_repeat('o', 32), 300);

        $this->expectException(InvalidPasswordSetupProofException::class);

        $other->verify($proof, UserId::fromString(self::USER_ID), TestProvider::now());
    }

    public function testRejectsAMalformedProof(): void
    {
        $this->expectException(InvalidPasswordSetupProofException::class);

        $this->proofs->verify('not-a-proof', UserId::fromString(self::USER_ID), TestProvider::now());
    }

    public function testRejectsAShortSecret(): void
    {
        $this->expectException(ProviderConfigurationException::class);

        new SignedPasswordSetupProof('too-short');
    }
}
