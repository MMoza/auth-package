<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Security;

use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\InvalidAuthorizationStateException;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;
use PhpAuth\Oidc\Security\AuthorizationState;
use PhpAuth\Oidc\Security\SignedAuthorizationState;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SignedAuthorizationState::class)]
#[CoversClass(AuthorizationState::class)]
final class SignedAuthorizationStateTest extends TestCase
{
    private const string SECRET = 'a-secret-with-at-least-32-bytes!!';

    private SignedAuthorizationState $signer;

    protected function setUp(): void
    {
        $this->signer = new SignedAuthorizationState(self::SECRET);
    }

    public function testRoundTripKeepsEveryValue(): void
    {
        $state = AuthorizationState::create(TestProvider::providerId(), TestProvider::now(), 600);

        $decoded = $this->signer->decode($this->signer->encode($state), TestProvider::providerId(), TestProvider::now());

        self::assertSame($state->state, $decoded->state);
        self::assertSame($state->nonce, $decoded->nonce);
        self::assertSame($state->codeVerifier, $decoded->codeVerifier);
        self::assertSame($state->issuedAt->getTimestamp(), $decoded->issuedAt->getTimestamp());
        self::assertSame($state->expiresAt->getTimestamp(), $decoded->expiresAt->getTimestamp());
    }

    public function testRejectsTamperedPayload(): void
    {
        $value = $this->signer->encode(AuthorizationState::create(TestProvider::providerId(), TestProvider::now(), 600));
        [$payload, $signature] = explode('.', $value);
        $tampered = ($payload[0] === 'A' ? 'B' : 'A') . substr($payload, 1);

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->signer->decode($tampered . '.' . $signature, TestProvider::providerId(), TestProvider::now());
    }

    public function testRejectsTamperedSignature(): void
    {
        $value = $this->signer->encode(AuthorizationState::create(TestProvider::providerId(), TestProvider::now(), 600));
        [$payload, $signature] = explode('.', $value);
        $last = substr($signature, -1);
        $tampered = substr($signature, 0, -1) . ($last === 'A' ? 'B' : 'A');

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->signer->decode($payload . '.' . $tampered, TestProvider::providerId(), TestProvider::now());
    }

    public function testRejectsValueSignedWithAnotherSecret(): void
    {
        $value = $this->signer->encode(AuthorizationState::create(TestProvider::providerId(), TestProvider::now(), 600));
        $other = new SignedAuthorizationState('another-secret-with-32-bytes!!!!');

        $this->expectException(InvalidAuthorizationStateException::class);

        $other->decode($value, TestProvider::providerId(), TestProvider::now());
    }

    public function testRejectsExpiredState(): void
    {
        $value = $this->signer->encode(AuthorizationState::create(TestProvider::providerId(), TestProvider::now(), 600));

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->signer->decode($value, TestProvider::providerId(), TestProvider::now()->modify('+600 seconds'));
    }

    public function testRejectsStateOfAnotherProvider(): void
    {
        $state = AuthorizationState::create(ProviderId::fromString('google'), TestProvider::now(), 600);

        $this->expectException(InvalidAuthorizationStateException::class);

        $this->signer->decode($this->signer->encode($state), TestProvider::providerId(), TestProvider::now());
    }

    public function testRejectsMalformedValue(): void
    {
        $this->expectException(InvalidAuthorizationStateException::class);

        $this->signer->decode('not-a-signed-value', TestProvider::providerId(), TestProvider::now());
    }

    public function testRejectsShortSecret(): void
    {
        $this->expectException(ProviderConfigurationException::class);

        new SignedAuthorizationState('too-short');
    }

    public function testCreateRejectsNonPositiveTtl(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AuthorizationState::create(TestProvider::providerId(), TestProvider::now(), 0);
    }
}
