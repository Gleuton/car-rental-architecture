<?php

declare(strict_types=1);

use App\Http\Requests\Client\IndexClientRequest;

it('maps every filter to the filter client dto', function () {
    $dto = IndexClientRequest::create('/api/clients', 'GET', [
        'search' => 'John',
        'order_by' => 'created_at',
        'direction' => 'desc',
        'per_page' => '10',
        'page' => '2',
    ])->toDTO();

    expect($dto->search)->toBe('John')
        ->and($dto->orderBy)->toBe('created_at')
        ->and($dto->direction)->toBe('desc')
        ->and($dto->perPage)->toBe(10)
        ->and($dto->page)->toBe(2);
});

it('leaves the search empty and starts at the first page when they are not sent', function () {
    $dto = IndexClientRequest::create('/api/clients', 'GET', [
        'order_by' => 'name',
        'direction' => 'asc',
        'per_page' => '15',
    ])->toDTO();

    expect($dto->search)->toBeNull()
        ->and($dto->page)->toBe(1);
});
