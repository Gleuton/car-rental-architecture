<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

final class ApplicationUsingInlineFullyQualifiedType
{
    public function fromRequest(\Illuminate\Http\Request $request): string
    {
        return '';
    }
}
