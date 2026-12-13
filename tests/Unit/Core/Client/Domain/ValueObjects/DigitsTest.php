<?php

declare(strict_types=1);

use App\Core\Client\Domain\ValueObjects\Digits;

it('keeps only the digits in their original order', function (string $input, string $expected) {
    expect(Digits::extract($input))->toBe($expected);
})->with([
    'masked document' => ['529.982.247-25', '52998224725'],
    'letters and symbols around' => ['a1b2-c3 ', '123'],
    'no digits' => ['abc', ''],
    'empty' => ['', ''],
]);
