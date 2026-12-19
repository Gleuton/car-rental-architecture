<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application;

use App\Models\User;

final class ApplicationUsingAppModels
{
    public function user(): ?User
    {
        return null;
    }
}
