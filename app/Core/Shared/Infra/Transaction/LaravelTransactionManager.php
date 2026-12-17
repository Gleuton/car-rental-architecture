<?php

declare(strict_types=1);

namespace App\Core\Shared\Infra\Transaction;

use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use Closure;
use Illuminate\Database\ConnectionInterface;

final readonly class LaravelTransactionManager implements TransactionManagerInterface
{
    public function __construct(private ConnectionInterface $connection) {}

    public function run(Closure $work): mixed
    {
        return $this->connection->transaction($work);
    }
}
