<?php

declare(strict_types=1);

namespace App\Support\PHPStan\Rules;

final class NoFrameworkInDomainRule extends FrameworkFreeLayerRule
{
    protected function layerName(): string
    {
        return 'Domain';
    }
}
