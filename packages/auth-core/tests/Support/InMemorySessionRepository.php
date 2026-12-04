<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Persistence\SessionRepositoryInterface;
use PhpAuth\Core\Domain\Session\Session;

final class InMemorySessionRepository implements SessionRepositoryInterface
{
    /** @var array<string, Session> */
    private array $sessions = [];

    public function __construct(private readonly OperationLog $log)
    {
    }

    public function add(Session $session): void
    {
        $this->log->record('sessions.add');

        $this->sessions[$session->id()->toString()] = $session;
    }

    /**
     * @return list<Session>
     */
    public function all(): array
    {
        return array_values($this->sessions);
    }
}
