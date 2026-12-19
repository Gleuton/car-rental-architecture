<?php

declare(strict_types=1);

use App\Http\Requests\Rental\StoreRentalRequest;

it('maps every validated field to the create rental dto', function () {
    $request = StoreRentalRequest::create('/api/rentals', 'POST', [
        'car_uuid' => '55555555-5555-4555-8555-555555555555',
        'client_uuid' => '66666666-6666-4666-8666-666666666666',
        'day_price_cents' => '5000',
        'start_date' => '2026-03-09 10:00:00',
        'end_date' => '2026-03-19 10:00:00',
    ]);

    $dto = $request->toDTO();

    expect($dto->carUuid)->toBe('55555555-5555-4555-8555-555555555555')
        ->and($dto->clientUuid)->toBe('66666666-6666-4666-8666-666666666666')
        ->and($dto->dayPriceCents)->toBe(5000)
        ->and($dto->startDate)->toBe('2026-03-09 10:00:00')
        ->and($dto->endDate)->toBe('2026-03-19 10:00:00');
});
