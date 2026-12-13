<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->repository = app(RentalRepositoryInterface::class);
    $this->car = Car::factory()->create();
    $this->existingRental = Rental::factory()->create([
        'car_uuid' => $this->car->uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
    ]);
});

it('tells whether a rental of the car intersects the window', function (string $windowStart, string $windowEnd, bool $expectedOverlap) {
    $window = RentalPeriod::fromStrings($windowStart, $windowEnd);

    expect($this->repository->existsOverlapping(Uuid::fromString($this->car->uuid), $window))->toBe($expectedOverlap);
})->with([
    'window ends exactly when the rental starts' => ['2026-03-10 08:00:00', '2026-03-10 10:00:00', false],
    'window ends one second after the rental starts' => ['2026-03-10 08:00:00', '2026-03-10 10:00:01', true],
    'window starts exactly when the rental ends' => ['2026-03-10 12:00:00', '2026-03-10 14:00:00', false],
    'window starts one second before the rental ends' => ['2026-03-10 11:59:59', '2026-03-10 14:00:00', true],
    'window inside the rental' => ['2026-03-10 10:30:00', '2026-03-10 11:30:00', true],
    'window containing the rental' => ['2026-03-10 09:00:00', '2026-03-10 13:00:00', true],
    'window equal to the rental' => ['2026-03-10 10:00:00', '2026-03-10 12:00:00', true],
    'window on another day' => ['2026-03-11 10:00:00', '2026-03-11 12:00:00', false],
]);

it('ignores rentals of other cars', function () {
    $window = RentalPeriod::fromStrings('2026-03-10 10:00:00', '2026-03-10 12:00:00');

    expect($this->repository->existsOverlapping(Uuid::fromString(Car::factory()->create()->uuid), $window))->toBeFalse();
});

it('ignores the given rental', function () {
    $window = RentalPeriod::fromStrings('2026-03-10 10:00:00', '2026-03-10 12:00:00');

    expect($this->repository->existsOverlapping(Uuid::fromString($this->car->uuid), $window, Uuid::fromString($this->existingRental->uuid)))->toBeFalse();
});

it('still finds other rentals of the car when ignoring one', function () {
    Rental::factory()->create([
        'car_uuid' => $this->car->uuid,
        'start_date' => '2026-03-10 13:00:00',
        'end_date' => '2026-03-10 15:00:00',
    ]);
    $window = RentalPeriod::fromStrings('2026-03-10 11:00:00', '2026-03-10 14:00:00');

    expect($this->repository->existsOverlapping(Uuid::fromString($this->car->uuid), $window, Uuid::fromString($this->existingRental->uuid)))->toBeTrue();
});

it('ignores canceled rentals of the car', function () {
    $this->existingRental->update(['status' => 'canceled']);
    $window = RentalPeriod::fromStrings('2026-03-10 10:00:00', '2026-03-10 12:00:00');

    expect($this->repository->existsOverlapping(Uuid::fromString($this->car->uuid), $window))->toBeFalse();
});

it('counts a returned rental until the real return', function (string $returnedAt, string $windowStart, bool $expectedOverlap) {
    $this->existingRental->update([
        'status' => 'returned',
        'initial_km' => 1000,
        'picked_up_at' => '2026-03-10 10:00:00',
        'final_km' => 1100,
        'returned_at' => $returnedAt,
    ]);
    $window = RentalPeriod::fromStrings($windowStart, '2026-03-10 18:00:00');

    expect($this->repository->existsOverlapping(Uuid::fromString($this->car->uuid), $window))->toBe($expectedOverlap);
})->with([
    'returned early, window starts exactly at the return' => ['2026-03-10 11:00:00', '2026-03-10 11:00:00', false],
    'returned early, window starts one second before the return' => ['2026-03-10 11:00:00', '2026-03-10 10:59:59', true],
    'returned late, window starts after the contracted end' => ['2026-03-10 13:00:00', '2026-03-10 12:30:00', true],
    'returned late, window starts exactly at the return' => ['2026-03-10 13:00:00', '2026-03-10 13:00:00', false],
]);
