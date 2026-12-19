<?php

declare(strict_types=1);

use App\Http\Requests\CarModel\IndexCarModelRequest;

it('maps every filter to the filter car model dto', function () {
    $dto = IndexCarModelRequest::create('/api/car-models', 'GET', [
        'search' => 'Corolla',
        'brand_uuid' => '33333333-3333-4333-8333-333333333333',
        'order_by' => 'created_at',
        'direction' => 'desc',
        'per_page' => '10',
        'page' => '2',
    ])->toDTO();

    expect($dto->search)->toBe('Corolla')
        ->and($dto->brandUuid)->toBe('33333333-3333-4333-8333-333333333333')
        ->and($dto->orderBy)->toBe('created_at')
        ->and($dto->direction)->toBe('desc')
        ->and($dto->perPage)->toBe(10)
        ->and($dto->page)->toBe(2);
});

it('leaves the search and brand empty and starts at the first page when they are not sent', function () {
    $dto = IndexCarModelRequest::create('/api/car-models', 'GET', [
        'order_by' => 'name',
        'direction' => 'asc',
        'per_page' => '15',
    ])->toDTO();

    expect($dto->search)->toBeNull()
        ->and($dto->brandUuid)->toBeNull()
        ->and($dto->page)->toBe(1);
});
