<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Application\DTOs;

use Illuminate\Http\UploadedFile;

final class NestedApplicationUsingIlluminate
{
    public function file(): ?UploadedFile
    {
        return null;
    }
}
