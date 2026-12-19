<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

use App\Http\Controllers\Controller;

final class ApplicationUsingAppHttp
{
    public function controller(): ?Controller
    {
        return null;
    }
}
