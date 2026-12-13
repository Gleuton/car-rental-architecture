<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Rental\Infra\Queries\EloquentCarAvailabilityQuery;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->carQuery = app(CarAvailabilityQueryInterface::class);
    $this->unknownCarUuid = '11111111-1111-4111-8111-111111111111';
});

it('is bound to the eloquent implementation', function () {
    expect($this->carQuery)->toBeInstanceOf(EloquentCarAvailabilityQuery::class);
});

it('tells whether a car exists', function () {
    $car = Car::factory()->create();

    expect($this->carQuery->exists(Uuid::fromString($car->uuid)))->toBeTrue()
        ->and($this->carQuery->exists(Uuid::fromString($this->unknownCarUuid)))->toBeFalse();
});

it('tells whether a car is available', function () {
    $availableCar = Car::factory()->available()->create();
    $unavailableCar = Car::factory()->unavailable()->create();

    expect($this->carQuery->isAvailable(Uuid::fromString($availableCar->uuid)))->toBeTrue()
        ->and($this->carQuery->isAvailable(Uuid::fromString($unavailableCar->uuid)))->toBeFalse()
        ->and($this->carQuery->isAvailable(Uuid::fromString($this->unknownCarUuid)))->toBeFalse();
});
