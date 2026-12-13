<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

use Illuminate\Support\{Arr, Str};

final class ApplicationUsingGroupedImport
{
    public function identifier(): string
    {
        return (string) Str::uuid().Arr::first([]);
    }
}
