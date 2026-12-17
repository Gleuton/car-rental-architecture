<?php

declare(strict_types=1);

namespace App\Core\Shared\Application\Transaction;

use Closure;

interface TransactionManagerInterface
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     *
     * @return TResult
     */
    public function run(Closure $work): mixed;
}
