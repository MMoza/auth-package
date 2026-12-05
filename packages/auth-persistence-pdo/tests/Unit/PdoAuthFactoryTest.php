<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Unit;

use PDO;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\NativePasswordHasher;
use PhpAuth\Persistence\Pdo\PdoAuthFactory;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoExternalIdentityRepository;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoTransactionManager;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdoAuthFactory::class)]
final class PdoAuthFactoryTest extends TestCase
{
    public function testWiresThePdoRepositoriesAndNativeImplementations(): void
    {
        $auth = PdoAuthFactory::create(new PDO('sqlite::memory:'));

        self::assertInstanceOf(PdoUserRepository::class, $auth->users);
        self::assertInstanceOf(PdoCredentialRepository::class, $auth->credentials);
        self::assertInstanceOf(PdoSessionRepository::class, $auth->sessions);
        self::assertInstanceOf(PdoExternalIdentityRepository::class, $auth->externalIdentities);
        self::assertInstanceOf(PdoTransactionManager::class, $auth->transactions);
        self::assertInstanceOf(SystemClock::class, $auth->clock);
        self::assertInstanceOf(NativePasswordHasher::class, $auth->passwordHasher);
        self::assertNull($auth->loginRateLimiter);
        self::assertNull($auth->registerRateLimiter);
    }

    public function testUsesTheGivenSessionPolicy(): void
    {
        $policy = SessionExpirationPolicy::create(3600, 900);

        $auth = PdoAuthFactory::create(new PDO('sqlite::memory:'), $policy);

        self::assertSame($policy, $auth->sessionPolicy);
    }
}
