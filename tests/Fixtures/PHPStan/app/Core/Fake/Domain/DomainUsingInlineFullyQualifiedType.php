<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Domain;

final class DomainUsingInlineFullyQualifiedType
{
    public function count(\Illuminate\Support\Collection $items): int
    {
        return $items->count();
    }
}
