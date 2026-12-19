<?php

declare(strict_types=1);

namespace App\Support\PHPStan\Rules;

final class NoFrameworkInApplicationRule extends FrameworkFreeLayerRule
{
    protected function layerName(): string
    {
        return 'Application';
    }

    /**
     * @return list<string>
     */
    protected function forbiddenCoreLayers(): array
    {
        return ['Infra'];
    }
}
