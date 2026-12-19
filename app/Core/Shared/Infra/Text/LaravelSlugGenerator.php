<?php

declare(strict_types=1);

namespace App\Core\Shared\Infra\Text;

use App\Core\Shared\Domain\Text\SlugGeneratorInterface;
use Illuminate\Support\Str;

final class LaravelSlugGenerator implements SlugGeneratorInterface
{
    public function slugify(string $text): string
    {
        return Str::slug($text);
    }
}
