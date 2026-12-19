<?php

declare(strict_types=1);

use App\Core\Shared\Domain\Text\SlugGeneratorInterface;
use App\Core\Shared\Infra\Text\LaravelSlugGenerator;

it('resolves the slug generator port to the Laravel implementation', function () {
    expect(app(SlugGeneratorInterface::class))->toBeInstanceOf(LaravelSlugGenerator::class);
});
