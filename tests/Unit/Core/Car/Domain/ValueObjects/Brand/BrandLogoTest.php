<?php

declare(strict_types=1);

use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Core\Car\Domain\ValueObjects\Brand\BrandLogo;

it('accepts a logo path within the length limit', function (string $path) {
    $logo = new BrandLogo($path);

    expect($logo->path)->toBe($path);
})->with([
    'single character' => 'a',
    'common path' => 'brands/2026-12-27-fiat.png',
    'maximum length (255)' => str_repeat('a', 255),
    'multibyte at maximum length (255)' => str_repeat('é', 255),
    'surrounded by spaces' => '  fiat.png  ',
]);

it('rejects an empty logo path', function (string $path) {
    new BrandLogo($path);
})->with([
    'empty' => '',
    'only spaces' => '   ',
])->throws(BrandDomainException::class, 'Brand logo path cannot be empty.');

it('rejects a logo path longer than 255 characters', function (string $path) {
    new BrandLogo($path);
})->with([
    'one above maximum (256)' => str_repeat('a', 256),
    'multibyte above maximum (256)' => str_repeat('é', 256),
])->throws(BrandDomainException::class, 'Brand logo path cannot exceed 255 characters.');
