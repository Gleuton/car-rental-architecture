<?php

declare(strict_types=1);

use App\Core\Car\Domain\Errors\CarError;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\ValueObjects\Mileage;

it('accepts zero or positive mileage', function (int $km) {
    $mileage = new Mileage($km);

    expect($mileage->mileage)->toBe($km);
})->with([
    'zero' => 0,
    'one' => 1,
    'high mileage' => 250_000,
]);

it('rejects negative mileage', function (int $km) {
    new Mileage($km);
})->with([
    'minus one' => -1,
    'large negative' => -100_000,
])->throws(CarDomainException::class, 'Kilometers must be zero or positive');

it('advances to the same or a higher km', function (int $newKm) {
    $mileage = new Mileage(10000);

    expect($mileage->advanceTo($newKm)->mileage)->toBe($newKm)
        ->and($mileage->mileage)->toBe(10000);
})->with([
    'same km' => 10000,
    'one km more' => 10001,
]);

it('does not go back to a lower km', function () {
    (new Mileage(10000))->advanceTo(9999);
})->throws(
    CarDomainException::class,
    CarError::KM_CANNOT_DECREASE->message(),
    CarError::KM_CANNOT_DECREASE->value,
);
