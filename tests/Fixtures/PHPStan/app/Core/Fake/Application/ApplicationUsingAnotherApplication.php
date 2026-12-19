<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

use App\Core\Shared\Application\Transaction\TransactionManagerInterface;

final class ApplicationUsingAnotherApplication
{
    public function __construct(private TransactionManagerInterface $transaction) {}

    public function run(): void
    {
        $this->transaction->run(static fn (): null => null);
    }
}
