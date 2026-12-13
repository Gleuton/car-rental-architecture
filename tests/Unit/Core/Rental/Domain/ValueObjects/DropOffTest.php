<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\DropOff;

it('records the km and the moment in UTC', function (int $km) {
    $dropOff = DropOff::at($km, new DateTimeImmutable('2030-05-22 21:30:00', new DateTimeZone('America/Sao_Paulo')));

    expect($dropOff->km)->toBe($km)
        ->and($dropOff->moment())->toBe('2030-05-23 00:30:00');
})->with([
    'zero km' => 0,
    'positive km' => 15300,
]);

it('rejects a negative km', function () {
    DropOff::at(-1, new DateTimeImmutable('2030-05-22 10:00:00'));
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_FINAL_KM->message(),
    RentalError::INVALID_FINAL_KM->value,
);
