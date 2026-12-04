<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo\Tests\Integration;

use PhpAuth\Core\Application\ChangePassword\ChangePassword;
use PhpAuth\Core\Application\ChangePassword\ChangePasswordRequest;
use PhpAuth\Core\Application\Login\LoginUser;
use PhpAuth\Core\Application\Login\LoginUserRequest;
use PhpAuth\Core\Application\Logout\LogoutUser;
use PhpAuth\Core\Application\Logout\LogoutUserRequest;
use PhpAuth\Core\Application\Register\RegisterUser;
use PhpAuth\Core\Application\Register\RegisterUserRequest;
use PhpAuth\Core\Application\ValidateSession\ValidateSession;
use PhpAuth\Core\Application\ValidateSession\ValidateSessionRequest;
use PhpAuth\Core\Clock\SystemClock;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Security\NativePasswordHasher;
use PhpAuth\Core\Security\RandomSessionTokenGenerator;
use PhpAuth\Core\Security\UuidV7Generator;
use PhpAuth\Persistence\Pdo\PdoCredentialRepository;
use PhpAuth\Persistence\Pdo\PdoSessionRepository;
use PhpAuth\Persistence\Pdo\PdoTransactionManager;
use PhpAuth\Persistence\Pdo\PdoUserRepository;
use PhpAuth\Persistence\Pdo\Tests\Support\DatabaseTestCase;

/**
 * End to end flow with the real use cases and the PDO repositories.
 */
final class AuthenticationFlowTest extends DatabaseTestCase
{
    private const string PASSWORD = 'correct horse battery staple';
    private const string NEW_PASSWORD = 'another correct horse battery';

    public function testRegisterLoginValidateChangePasswordAndLogout(): void
    {
        $clock = new SystemClock();
        $users = new PdoUserRepository(self::$pdo);
        $credentials = new PdoCredentialRepository(self::$pdo);
        $sessions = new PdoSessionRepository(self::$pdo);
        $hasher = new NativePasswordHasher();
        $ids = new UuidV7Generator($clock);
        $tokens = new RandomSessionTokenGenerator();
        $transactions = new PdoTransactionManager(self::$pdo);
        $policy = SessionExpirationPolicy::default();

        $register = new RegisterUser($users, $credentials, $hasher, $ids, $clock, $transactions);
        $login = new LoginUser($users, $credentials, $sessions, $hasher, $tokens, $ids, $clock, $policy);
        $validate = new ValidateSession($users, $sessions, $clock, $policy);
        $logout = new LogoutUser($sessions, $clock);
        $changePassword = new ChangePassword($users, $credentials, $sessions, $hasher, $clock, $transactions);

        $registered = $register->execute(new RegisterUserRequest('User@Example.com', self::PASSWORD));
        $loggedIn = $login->execute(new LoginUserRequest('user@example.com', self::PASSWORD));

        $validated = $validate->execute(new ValidateSessionRequest($loggedIn->token->toString()));
        self::assertNotNull($validated);
        self::assertTrue($validated->userId->equals($registered->userId));

        $changePassword->execute(new ChangePasswordRequest(
            $registered->userId->toString(),
            self::PASSWORD,
            self::NEW_PASSWORD,
        ));
        self::assertNull($validate->execute(new ValidateSessionRequest($loggedIn->token->toString())));

        $loggedInAgain = $login->execute(new LoginUserRequest('user@example.com', self::NEW_PASSWORD));
        self::assertNotNull($validate->execute(new ValidateSessionRequest($loggedInAgain->token->toString())));

        $logout->execute(new LogoutUserRequest($loggedInAgain->token->toString()));
        self::assertNull($validate->execute(new ValidateSessionRequest($loggedInAgain->token->toString())));
    }
}
