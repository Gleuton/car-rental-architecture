<?php

declare(strict_types=1);

use App\Http\Requests\Rental\ReturnCarRequest;

it('maps the rental uuid and the final km to the return car dto', function () {
    $rentalUuid = '44444444-4444-4444-8444-444444444444';
    $request = ReturnCarRequest::create('/api/rentals/'.$rentalUuid.'/return', 'POST', ['final_km' => '15350']);

    $dto = $request->toDTO($rentalUuid);

    expect($dto->uuid)->toBe($rentalUuid)
        ->and($dto->finalKm)->toBe(15350);
});
