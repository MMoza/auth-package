<?php

declare(strict_types=1);

namespace PhpAuth\Persistence\Pdo;

use PDO;
use PhpAuth\Core\Contracts\Transaction\TransactionManagerInterface;
use Throwable;

/**
 * Transaction manager backed by the PDO connection.
 *
 * Nested transactions are not supported: calling transactional() while a
 * transaction is active fails.
 */
final class PdoTransactionManager implements TransactionManagerInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function transactional(callable $operation): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $operation();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
