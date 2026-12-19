<?php

declare(strict_types=1);

use App\Http\Requests\Car\IndexCarRequest;

it('maps every filter to the list car dto', function () {
    $dto = IndexCarRequest::create('/api/cars', 'GET', [
        'license_plate' => 'ABC',
        'order_by' => 'created_at',
        'direction' => 'desc',
        'per_page' => '10',
        'page' => '2',
    ])->toDTO();

    expect($dto->licensePlate)->toBe('ABC')
        ->and($dto->orderBy)->toBe('created_at')
        ->and($dto->direction)->toBe('desc')
        ->and($dto->perPage)->toBe(10)
        ->and($dto->page)->toBe(2);
});

it('leaves the plate filter empty and starts at the first page when they are not sent', function () {
    $dto = IndexCarRequest::create('/api/cars', 'GET', [
        'order_by' => 'license_plate',
        'direction' => 'asc',
        'per_page' => '15',
    ])->toDTO();

    expect($dto->licensePlate)->toBeNull()
        ->and($dto->page)->toBe(1);
});
