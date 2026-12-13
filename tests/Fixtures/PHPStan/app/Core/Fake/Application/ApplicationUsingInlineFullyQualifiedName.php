<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

final class ApplicationUsingInlineFullyQualifiedName
{
    public function identifier(): string
    {
        return (string) \Illuminate\Support\Str::uuid();
    }
}
