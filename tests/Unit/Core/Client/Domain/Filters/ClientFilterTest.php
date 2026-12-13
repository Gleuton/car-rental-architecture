<?php

declare(strict_types=1);

use App\Core\Client\Domain\Filters\ClientFilter;

it('extracts the cpf digits from the search term', function (?string $search, ?string $expectedCpfDigits) {
    $filter = ClientFilter::create($search, 'name', 'asc', 15, 1);

    expect($filter->search)->toBe($search)
        ->and($filter->cpfDigits())->toBe($expectedCpfDigits);
})->with([
    'masked cpf prefix' => ['529.982', '529982'],
    'digits only' => ['52998224725', '52998224725'],
    'name without digits' => ['john', null],
    'no search' => [null, null],
]);
