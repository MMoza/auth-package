<?php

declare(strict_types=1);

namespace PhpAuth\Tests\Contract;

use DateTimeImmutable;
use DateTimeZone;
use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use PhpAuth\Core\Domain\Session\HashedSessionToken;
use PhpAuth\Core\Domain\Session\Session;
use PhpAuth\Core\Domain\Session\SessionExpirationPolicy;
use PhpAuth\Core\Domain\Session\SessionId;
use PhpAuth\Core\Domain\Session\SessionToken;
use Throwable;

/**
 * Behaviour that every implementation of SessionRepositoryInterface must
 * satisfy.
 */
trait SessionRepositoryContract
{
    private const string USER_ID = '0193a5f0-0000-7000-8000-000000000001';
    private const string OTHER_USER_ID = '0193a5f0-0000-7000-8000-000000000002';
    private const string SESSION_ID = '0193a5f0-0000-7000-8000-000000000010';
    private const string OTHER_SESSION_ID = '0193a5f0-0000-7000-8000-000000000011';
    private const string THIRD_SESSION_ID = '0193a5f0-0000-7000-8000-000000000012';
    private const string TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdE';
    private const string OTHER_TOKEN = 'ZyXwVuTsRqPoNmLkJiHgFeDcBa9876543210-_ZyXwV';
    private const string THIRD_TOKEN = 'MnOpQrStUvWxYz0123456789-_AbCdEfGhIjKlMnOpQ';

    /**
     * Returns the repository after emptying its storage.
     */
    abstract protected function sessionRepositoryOnEmptyStorage(): SessionRepositoryInterface;

    /**
     * Stores a user, which the session repository needs to exist.
     */
    abstract protected function persistUser(User $user): void;

    public function testFindsAStoredSessionById(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $session = self::session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $repository->add($session);

        $found = $repository->findById($session->id());

        self::assertNotNull($found);
        self::assertTrue($found->userId()->equals($session->userId()));
        self::assertTrue($found->tokenHash()->equals($session->tokenHash()));
        self::assertEquals($session->createdAt(), $found->createdAt());
        self::assertEquals($session->lastActivityAt(), $found->lastActivityAt());
        self::assertEquals($session->expiresAt(), $found->expiresAt());
        self::assertNull($found->revokedAt());
    }

    public function testFindsAStoredSessionByTokenHash(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $session = self::session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $repository->add($session);

        $found = $repository->findByTokenHash($session->tokenHash());

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($session->id()));
    }

    public function testReturnsNullForAnUnknownTokenHash(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::session(self::SESSION_ID, self::USER_ID, self::TOKEN));

        $unknown = HashedSessionToken::fromToken(SessionToken::fromString(self::OTHER_TOKEN));

        self::assertNull($repository->findByTokenHash($unknown));
    }

    public function testReturnsNullForAnUnknownId(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();

        self::assertNull($repository->findById(SessionId::fromString(self::THIRD_SESSION_ID)));
    }

    public function testUpdatePersistsActivityAndRevocation(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $session = self::session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $repository->add($session);

        $policy = SessionExpirationPolicy::create(3600, 1800);
        $session->recordActivity($session->createdAt()->modify('+100 seconds'), $policy);
        $session->revoke($session->createdAt()->modify('+200 seconds'));
        $repository->update($session);

        $found = $repository->findById($session->id());

        self::assertNotNull($found);
        self::assertEquals($session->lastActivityAt(), $found->lastActivityAt());
        self::assertEquals($session->revokedAt(), $found->revokedAt());
    }

    public function testRevokesEverySessionOfTheUser(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $first = self::session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $second = self::session(self::OTHER_SESSION_ID, self::USER_ID, self::OTHER_TOKEN);
        $other = self::session(self::THIRD_SESSION_ID, self::OTHER_USER_ID, self::THIRD_TOKEN);
        $repository->add($first);
        $repository->add($second);
        $repository->add($other);

        $revokedAt = $first->createdAt()->modify('+10 seconds');
        $revoked = $repository->revokeAllForUser(UserId::fromString(self::USER_ID), $revokedAt);

        self::assertSame(2, $revoked);
        self::assertEquals($revokedAt, $repository->findById($first->id())?->revokedAt());
        self::assertEquals($revokedAt, $repository->findById($second->id())?->revokedAt());
        self::assertNull($repository->findById($other->id())?->revokedAt());
    }

    public function testRevokeAllDoesNotCountRevokedSessions(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $session = self::session(self::SESSION_ID, self::USER_ID, self::TOKEN);
        $session->revoke($session->createdAt());
        $repository->add($session);

        $revoked = $repository->revokeAllForUser(UserId::fromString(self::USER_ID), $session->createdAt());

        self::assertSame(0, $revoked);
    }

    public function testRejectsADuplicatedTokenHash(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $repository->add(self::session(self::SESSION_ID, self::USER_ID, self::TOKEN));

        $this->expectException(Throwable::class);

        $repository->add(self::session(self::OTHER_SESSION_ID, self::OTHER_USER_ID, self::TOKEN));
    }

    public function testPurgeDeletesOnlyTheSessionsThatCanNoLongerBeUsed(): void
    {
        $repository = $this->sessionRepositoryOnEmptyStorage();
        $this->persistUsers();
        $policy = SessionExpirationPolicy::create(3600, 1800);
        $now = self::now();

        $active = self::session(self::SESSION_ID, self::USER_ID, self::TOKEN);

        $expired = Session::reconstitute(
            SessionId::fromString(self::OTHER_SESSION_ID),
            UserId::fromString(self::USER_ID),
            HashedSessionToken::fromToken(SessionToken::fromString(self::OTHER_TOKEN)),
            $now->modify('-7200 seconds'),
            $now->modify('-3600 seconds'),
            $now->modify('-1 second'),
            null,
        );

        $idle = Session::reconstitute(
            SessionId::fromString(self::THIRD_SESSION_ID),
            UserId::fromString(self::OTHER_USER_ID),
            HashedSessionToken::fromToken(SessionToken::fromString(self::THIRD_TOKEN)),
            $now->modify('-2000 seconds'),
            $now->modify('-1900 seconds'),
            $now->modify('+3600 seconds'),
            null,
        );

        $revoked = Session::reconstitute(
            SessionId::fromString('0193a5f0-0000-7000-8000-000000000013'),
            UserId::fromString(self::OTHER_USER_ID),
            HashedSessionToken::fromToken(SessionToken::fromString('AbCdEfGhIjKlMnOpQrStUvWxYz0123456789-_AbCdG')),
            $now->modify('-100 seconds'),
            $now->modify('-50 seconds'),
            $now->modify('+3600 seconds'),
            $now->modify('-10 seconds'),
        );

        foreach ([$active, $expired, $idle, $revoked] as $session) {
            $repository->add($session);
        }

        $deleted = $repository->purge($now, $policy);

        self::assertSame(3, $deleted);
        self::assertNotNull($repository->findById($active->id()));
        self::assertNull($repository->findById($expired->id()));
        self::assertNull($repository->findById($idle->id()));
        self::assertNull($repository->findById($revoked->id()));
    }

    private function persistUsers(): void
    {
        $this->persistUser(self::user(self::USER_ID, 'user@example.com'));
        $this->persistUser(self::user(self::OTHER_USER_ID, 'other@example.com'));
    }

    private static function user(string $id, string $email): User
    {
        return User::register(UserId::fromString($id), Email::fromString($email), self::now());
    }

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-04 10:00:00.123456', new DateTimeZone('UTC'));
    }

    private static function session(string $id, string $userId, string $token): Session
    {
        return Session::start(
            SessionId::fromString($id),
            UserId::fromString($userId),
            HashedSessionToken::fromToken(SessionToken::fromString($token)),
            self::now(),
            SessionExpirationPolicy::create(3600, 1800),
        );
    }
}
