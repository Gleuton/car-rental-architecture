<?php

declare(strict_types=1);

use App\Core\Shared\Infra\Text\LaravelSlugGenerator;

it('turns a text into a lowercase hyphenated slug', function (string $text, string $expectedSlug) {
    expect((new LaravelSlugGenerator())->slugify($text))->toBe($expectedSlug);
})->with([
    'single word' => ['Fiat', 'fiat'],
    'words separated by spaces' => ['Land Rover', 'land-rover'],
    'accented letters' => ['Citroën', 'citroen'],
    'symbols between words' => ['Mercedes-Benz & Co.', 'mercedes-benz-co'],
]);
