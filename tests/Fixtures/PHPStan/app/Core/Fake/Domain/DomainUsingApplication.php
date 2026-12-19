<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Domain;

use App\Core\Shared\Application\Transaction\TransactionManagerInterface;

final class DomainUsingApplication
{
    public function transaction(): ?TransactionManagerInterface
    {
        return null;
    }
}
