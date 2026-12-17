<?php

declare(strict_types=1);

namespace Tests\Fixtures\Transaction;

use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use Closure;

final class TransactionManagerSpy implements TransactionManagerInterface
{
    private bool $running = false;

    public function run(Closure $work): mixed
    {
        $this->running = true;

        try {
            return $work();
        } finally {
            $this->running = false;
        }
    }

    public function isRunning(): bool
    {
        return $this->running;
    }
}
