<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use Illuminate\Support\Str;

const TEST_RENTAL_UUID = '33333333-3333-4333-8333-333333333333';

it('can create a Rental instance', function () {
    $dayPrice = Money::fromCents(5000);
    $period = RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-19 10:00:00');

    $rental = Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: $dayPrice,
        period: $period,
        initialKm: 1000,
        finalKm: 1500,
    );

    expect($rental->dayPrice)->toBe($dayPrice)
        ->and($rental->period)->toBe($period)
        ->and($rental->initialKm)->toBe(1000)
        ->and($rental->finalKm)->toBe(1500)
        ->and($rental->uuid)->toBe(TEST_RENTAL_UUID);
});

it('can restore a Rental instance with uuid', function () {
    $uuid = (string) Str::uuid();
    $dayPrice = Money::fromCents(5000);
    $period = RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-19 10:00:00');

    $rental = Rental::restore(
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: $dayPrice,
        period: $period,
        initialKm: 1000,
        finalKm: 1500,
        uuid: $uuid,
    );

    expect($rental->uuid)->toBe($uuid)
        ->and($rental->dayPrice)->toBe($dayPrice)
        ->and($rental->period)->toBe($period)
        ->and($rental->initialKm)->toBe(1000)
        ->and($rental->finalKm)->toBe(1500);
});

it('charges the day price for every started day of the period', function (
    int $dayPriceCents,
    string $endDate,
    int $expectedTotalCents,
) {
    $rental = Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: Money::fromCents($dayPriceCents),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', $endDate),
        initialKm: 1000,
        finalKm: 1500,
    );

    expect($rental->totalPrice()->cents)->toBe($expectedTotalCents);
})->with([
    'ten exact days' => [5000, '2026-03-19 10:00:00', 50000],
    'two days and one hour' => [5000, '2026-03-11 11:00:00', 15000],
    'same start and end charges the minimum of one day' => [5000, '2026-03-09 10:00:00', 5000],
    'free day price' => [0, '2026-03-19 10:00:00', 0],
]);

it('accepts mileage on the limits of the rules', function (int $initialKm, int $finalKm) {
    $rental = Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: Money::fromCents(5000),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-10 10:00:00'),
        initialKm: $initialKm,
        finalKm: $finalKm,
    );

    expect($rental->initialKm)->toBe($initialKm)
        ->and($rental->finalKm)->toBe($finalKm);
})->with([
    'zero initial and final km' => [0, 0],
    'zero initial km' => [0, 1500],
    'final km equal to initial km' => [1000, 1000],
    'final km one above initial km' => [1000, 1001],
]);

it('throws RentalDomainException when initial km is negative', function () {
    Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: Money::fromCents(5000),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-10 10:00:00'),
        initialKm: -1,
        finalKm: 1500,
    );
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_INITIAL_KM->message(),
    RentalError::INVALID_INITIAL_KM->value
);

it('throws RentalDomainException when final km is negative', function () {
    Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: Money::fromCents(5000),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-10 10:00:00'),
        initialKm: 1000,
        finalKm: -1,
    );
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_FINAL_KM->message(),
    RentalError::INVALID_FINAL_KM->value
);

it('throws RentalDomainException when final km is less than initial km', function () {
    Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: (string) Str::uuid(),
        clientUuid: (string) Str::uuid(),
        dayPrice: Money::fromCents(5000),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-10 10:00:00'),
        initialKm: 1000,
        finalKm: 999,
    );
})->throws(
    RentalDomainException::class,
    RentalError::FINAL_KM_LESS_THAN_INITIAL->message(),
    RentalError::FINAL_KM_LESS_THAN_INITIAL->value
);
