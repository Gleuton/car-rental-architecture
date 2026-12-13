<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Domain;

use Illuminate\Support\{Arr, Str};

final class DomainUsingGroupedImport
{
    public function identifier(): string
    {
        return (string) Str::uuid().Arr::first([]);
    }
}
