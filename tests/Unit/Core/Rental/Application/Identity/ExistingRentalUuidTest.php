<?php

declare(strict_types=1);

use App\Core\Rental\Application\Identity\ExistingRentalUuid;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;

it('reads a well formed rental uuid', function () {
    $rentalUuid = ExistingRentalUuid::fromString('11111111-1111-4111-8111-111111111111');

    expect($rentalUuid->value)->toBe('11111111-1111-4111-8111-111111111111');
});

it('treats a malformed rental uuid as a rental that does not exist', function () {
    ExistingRentalUuid::fromString('not-a-uuid');
})->throws(RentalNotFoundException::class);
