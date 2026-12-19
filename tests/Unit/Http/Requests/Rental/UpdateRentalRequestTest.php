<?php

declare(strict_types=1);

use App\Http\Requests\Rental\UpdateRentalRequest;

const UPDATE_REQUEST_RENTAL_UUID = '44444444-4444-4444-8444-444444444444';

it('maps every sent field to the update rental dto', function () {
    $request = UpdateRentalRequest::create('/api/rentals/'.UPDATE_REQUEST_RENTAL_UUID, 'PUT', [
        'car_uuid' => '55555555-5555-4555-8555-555555555555',
        'client_uuid' => '66666666-6666-4666-8666-666666666666',
        'day_price_cents' => '7000',
        'start_date' => '2026-03-09 10:00:00',
        'end_date' => '2026-03-19 10:00:00',
    ]);

    $dto = $request->toDTO(UPDATE_REQUEST_RENTAL_UUID);

    expect($dto->uuid)->toBe(UPDATE_REQUEST_RENTAL_UUID)
        ->and($dto->carUuid)->toBe('55555555-5555-4555-8555-555555555555')
        ->and($dto->clientUuid)->toBe('66666666-6666-4666-8666-666666666666')
        ->and($dto->dayPriceCents)->toBe(7000)
        ->and($dto->startDate)->toBe('2026-03-09 10:00:00')
        ->and($dto->endDate)->toBe('2026-03-19 10:00:00');
});

it('leaves absent fields empty so the rental keeps its current values', function () {
    $request = UpdateRentalRequest::create('/api/rentals/'.UPDATE_REQUEST_RENTAL_UUID, 'PUT', []);

    $dto = $request->toDTO(UPDATE_REQUEST_RENTAL_UUID);

    expect($dto->carUuid)->toBeNull()
        ->and($dto->clientUuid)->toBeNull()
        ->and($dto->dayPriceCents)->toBeNull()
        ->and($dto->startDate)->toBeNull()
        ->and($dto->endDate)->toBeNull();
});

it('keeps a zero day price instead of treating it as absent', function () {
    $request = UpdateRentalRequest::create('/api/rentals/'.UPDATE_REQUEST_RENTAL_UUID, 'PUT', ['day_price_cents' => '0']);

    expect($request->toDTO(UPDATE_REQUEST_RENTAL_UUID)->dayPriceCents)->toBe(0);
});
