<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

use App\Core\Shared\Infra\Adapters\LaravelUploadedFileAdapter;

final class ApplicationUsingInfra
{
    public function adapter(): ?LaravelUploadedFileAdapter
    {
        return null;
    }
}
