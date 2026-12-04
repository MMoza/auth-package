<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Tests\Unit\Provider;

use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;
use PhpAuth\Oidc\Exception\UnknownProviderException;
use PhpAuth\Oidc\Provider\ProviderRegistry;
use PhpAuth\Oidc\Tests\Support\TestProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProviderRegistry::class)]
final class ProviderRegistryTest extends TestCase
{
    public function testReturnsRegisteredProvider(): void
    {
        $registry = new ProviderRegistry([TestProvider::provider()]);

        self::assertSame(TestProvider::CLIENT_ID, $registry->get(TestProvider::providerId())->clientId);
    }

    public function testRejectsUnknownProvider(): void
    {
        $this->expectException(UnknownProviderException::class);

        (new ProviderRegistry())->get(ProviderId::fromString('google'));
    }

    public function testRejectsDuplicatedProvider(): void
    {
        $this->expectException(ProviderConfigurationException::class);

        new ProviderRegistry([TestProvider::provider(), TestProvider::provider()]);
    }
}
