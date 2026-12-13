<?php

declare(strict_types=1);

use App\Core\Car\Domain\Errors\CarError;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Queries\CarRentalsQueryInterface;
use App\Core\Car\Domain\Roles\CarWithoutRentalsRole;

beforeEach(function () {
    $this->carUuid = '11111111-1111-4111-8111-111111111111';
    $this->rentalsQuery = Mockery::mock(CarRentalsQueryInterface::class);
    $this->role = new CarWithoutRentalsRole($this->rentalsQuery);
});

it('accepts a car without rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->carUuid)->once()->andReturn(false);

    $this->role->validate($this->carUuid);

    expect(true)->toBeTrue();
});

it('rejects a car with rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->carUuid)->andReturn(true);

    $this->role->validate($this->carUuid);
})->throws(CarDomainException::class, CarError::HAS_RENTALS->message(), CarError::HAS_RENTALS->value);
