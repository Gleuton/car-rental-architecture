<?php

declare(strict_types=1);

use App\Core\Car\Domain\Queries\CarRentalsQueryInterface;
use App\Models\Car;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('tells whether a car has rentals', function () {
    $rental = Rental::factory()->create();
    $carWithoutRentals = Car::factory()->create();
    $query = app(CarRentalsQueryInterface::class);

    expect($query->hasRentals($rental->car_uuid))->toBeTrue()
        ->and($query->hasRentals($carWithoutRentals->uuid))->toBeFalse();
});
