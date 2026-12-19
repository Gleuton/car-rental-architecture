<?php

declare(strict_types=1);

namespace App\Core\Shared\Domain\Text;

interface SlugGeneratorInterface
{
    public function slugify(string $text): string;
}
