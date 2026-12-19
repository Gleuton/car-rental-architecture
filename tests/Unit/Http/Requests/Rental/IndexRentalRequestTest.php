<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Http\Requests\Rental\IndexRentalRequest;

it('maps every filter to the filter rental dto', function () {
    $request = IndexRentalRequest::create('/api/rentals', 'GET', [
        'start_date_from' => '2026-01-01 00:00:00',
        'start_date_to' => '2026-01-31 00:00:00',
        'end_date_from' => '2026-02-01 00:00:00',
        'end_date_to' => '2026-02-28 00:00:00',
        'status' => 'returned',
        'client_uuid' => '11111111-1111-4111-8111-111111111111',
        'car_uuid' => '22222222-2222-4222-8222-222222222222',
        'order_by' => 'end_date',
        'direction' => 'desc',
        'per_page' => '10',
        'page' => '3',
    ]);

    $dto = $request->toDTO();

    expect($dto->startDateFrom)->toBe('2026-01-01 00:00:00')
        ->and($dto->startDateTo)->toBe('2026-01-31 00:00:00')
        ->and($dto->endDateFrom)->toBe('2026-02-01 00:00:00')
        ->and($dto->endDateTo)->toBe('2026-02-28 00:00:00')
        ->and($dto->status)->toBe(RentalStatus::RETURNED)
        ->and($dto->clientUuid)->toBe('11111111-1111-4111-8111-111111111111')
        ->and($dto->carUuid)->toBe('22222222-2222-4222-8222-222222222222')
        ->and($dto->orderBy)->toBe('end_date')
        ->and($dto->direction)->toBe('desc')
        ->and($dto->perPage)->toBe(10)
        ->and($dto->page)->toBe(3);
});

it('leaves absent filters empty and starts at the first page', function () {
    $request = IndexRentalRequest::create('/api/rentals', 'GET', [
        'order_by' => 'start_date',
        'direction' => 'asc',
        'per_page' => '15',
    ]);

    $dto = $request->toDTO();

    expect($dto->startDateFrom)->toBeNull()
        ->and($dto->startDateTo)->toBeNull()
        ->and($dto->endDateFrom)->toBeNull()
        ->and($dto->endDateTo)->toBeNull()
        ->and($dto->status)->toBeNull()
        ->and($dto->clientUuid)->toBeNull()
        ->and($dto->carUuid)->toBeNull()
        ->and($dto->page)->toBe(1);
});
