<?php

declare(strict_types=1);

namespace PhpAuth\Core\Tests\Support;

use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use Throwable;

/**
 * Transaction manager that records begin, commit and rollback.
 *
 * It does not undo the writes of the in-memory repositories: the rollback
 * behaviour of the real adapter is covered by integration tests.
 */
final class InMemoryTransactionManager implements TransactionManagerInterface
{
    public function __construct(private readonly OperationLog $log)
    {
    }

    public function transactional(callable $operation): mixed
    {
        $this->log->record('transaction.begin');

        try {
            $result = $operation();
            $this->log->record('transaction.commit');

            return $result;
        } catch (Throwable $exception) {
            $this->log->record('transaction.rollback');

            throw $exception;
        }
    }
}
