<?php

declare(strict_types=1);

namespace App\Core\Car\Application\DTOs\Brand;

use App\Core\Shared\Domain\Storage\DomainFile;

readonly class UpdateBrandDTO
{
    public function __construct(
        public string $uuid,
        public ?string $name,
        public ?DomainFile $imageFile = null
    ) {}
}
