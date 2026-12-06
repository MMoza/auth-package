<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Persistence\UserRepositoryInterface;
use PhpAuth\Core\Domain\Identity\DuplicateEmailException;
use PhpAuth\Core\Domain\Identity\Email;
use PhpAuth\Core\Domain\Identity\User;
use PhpAuth\Core\Domain\Identity\UserId;
use RuntimeException;
use Throwable;

final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<string, User> */
    private array $users = [];

    private ?Throwable $addFailure = null;

    public function __construct(private readonly OperationLog $log)
    {
    }

    public function findByEmail(Email $email): ?User
    {
        $this->log->record('users.findByEmail');

        foreach ($this->users as $user) {
            if ($user->email()->equals($email)) {
                return $user;
            }
        }

        return null;
    }

    public function findById(UserId $id): ?User
    {
        $this->log->record('users.findById');

        return $this->users[$id->toString()] ?? null;
    }

    public function add(User $user): void
    {
        $this->log->record('users.add');

        if ($this->addFailure !== null) {
            $failure = $this->addFailure;
            $this->addFailure = null;

            throw $failure;
        }

        foreach ($this->users as $existing) {
            if ($existing->email()->equals($user->email())) {
                throw new DuplicateEmailException('The email address is already registered.');
            }
        }

        $this->users[$user->id()->toString()] = $user;
    }

    public function update(User $user): void
    {
        $this->log->record('users.update');

        $key = $user->id()->toString();

        if (!isset($this->users[$key])) {
            throw new RuntimeException('The user does not exist.');
        }

        $this->users[$key] = $user;
    }

    /**
     * Makes the next call to add() fail, for example with a duplicate email
     * exception, as a database unique constraint would.
     */
    public function failNextAddWith(Throwable $failure): void
    {
        $this->addFailure = $failure;
    }

    /**
     * @return list<User>
     */
    public function all(): array
    {
        return array_values($this->users);
    }
}
