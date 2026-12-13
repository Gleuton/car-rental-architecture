<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\PickUp;

it('records the km and the moment in UTC', function (int $km) {
    $pickUp = PickUp::at($km, new DateTimeImmutable('2030-05-20 07:00:00', new DateTimeZone('America/Sao_Paulo')));

    expect($pickUp->km)->toBe($km)
        ->and($pickUp->moment())->toBe('2030-05-20 10:00:00');
})->with([
    'zero km' => 0,
    'positive km' => 15000,
]);

it('rejects a negative km', function () {
    PickUp::at(-1, new DateTimeImmutable('2030-05-20 10:00:00'));
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_INITIAL_KM->message(),
    RentalError::INVALID_INITIAL_KM->value,
);
