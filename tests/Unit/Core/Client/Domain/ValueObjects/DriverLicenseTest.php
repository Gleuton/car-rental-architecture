<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\ValueObjects\DriverLicense;

it('keeps the digits of the number and the expiration date', function (string $number, string $expectedNumber) {
    $driverLicense = DriverLicense::from($number, '2030-05-20');

    expect($driverLicense->number)->toBe($expectedNumber)
        ->and($driverLicense->expiresAt())->toBe('2030-05-20');
})->with([
    'digits only' => ['12345678901', '12345678901'],
    'with spaces and symbols' => [' 123.456.789-01 ', '12345678901'],
]);

it('rejects a number without exactly eleven digits', function (string $number) {
    DriverLicense::from($number, '2030-05-20');
})->with([
    'empty' => '',
    'ten digits' => '1234567890',
    'twelve digits' => '123456789012',
    'letters only' => 'abcdefghijk',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_DRIVER_LICENSE_NUMBER->message(),
    ClientError::INVALID_DRIVER_LICENSE_NUMBER->value,
);

it('rejects an expiration that is not a real Y-m-d date', function (string $expiresAt) {
    DriverLicense::from('12345678901', $expiresAt);
})->with([
    'empty' => '',
    'brazilian format' => '20/05/2030',
    'without leading zeros' => '2030-5-20',
    'with time' => '2030-05-20 10:00:00',
    'nonexistent day' => '2030-02-30',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_DRIVER_LICENSE_EXPIRATION->message(),
    ClientError::INVALID_DRIVER_LICENSE_EXPIRATION->value,
);

it('is valid until the end of the expiration day', function (string $moment, bool $expectedValidity) {
    $driverLicense = DriverLicense::from('12345678901', '2030-05-20');

    expect($driverLicense->isValidOn(new DateTimeImmutable($moment)))->toBe($expectedValidity);
})->with([
    'day before' => ['2030-05-19 23:59:59 UTC', true],
    'start of expiration day' => ['2030-05-20 00:00:00 UTC', true],
    'end of expiration day' => ['2030-05-20 23:59:59 UTC', true],
    'start of next day' => ['2030-05-21 00:00:00 UTC', false],
    'next day in another timezone' => ['2030-05-20 22:00:00 -03:00', false],
    'same day in another timezone' => ['2030-05-21 01:00:00 +03:00', true],
]);
