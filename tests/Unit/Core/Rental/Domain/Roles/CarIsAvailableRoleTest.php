<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Rental\Domain\Roles\CarIsAvailableRole;
use App\Core\Shared\Domain\ValueObjects\Uuid;

beforeEach(function () {
    $this->carUuid = '11111111-1111-4111-8111-111111111111';
    $this->carQuery = Mockery::mock(CarAvailabilityQueryInterface::class);
    $this->role = new CarIsAvailableRole($this->carQuery);
});

it('accepts a car that is available', function () {
    $this->carQuery->shouldReceive('isAvailable')
        ->with(sameUuid($this->carUuid))
        ->once()
        ->andReturn(true);

    $this->role->validate(Uuid::fromString($this->carUuid));

    expect(true)->toBeTrue();
});

it('rejects a car that is not available', function () {
    $this->carQuery->shouldReceive('isAvailable')
        ->with(sameUuid($this->carUuid))
        ->once()
        ->andReturn(false);

    $this->role->validate(Uuid::fromString($this->carUuid));
})->throws(
    RentalDomainException::class,
    RentalError::CAR_UNAVAILABLE->message(),
    RentalError::CAR_UNAVAILABLE->value,
);
