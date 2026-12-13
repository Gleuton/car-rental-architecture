<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Core\Rental\Domain\Roles\ClientHasValidDriverLicenseRole;
use App\Core\Shared\Domain\ValueObjects\Uuid;

beforeEach(function () {
    $this->clientUuid = '11111111-1111-4111-8111-111111111111';
    $this->clientQuery = Mockery::mock(ClientDriverLicenseQueryInterface::class);
    $this->clientQuery->shouldReceive('driverLicenseExpirationOf')->with(sameUuid($this->clientUuid))->andReturn('2030-05-20');
    $this->role = new ClientHasValidDriverLicenseRole($this->clientQuery);
});

it('accepts a driver license until the end of the expiration day', function (string $moment) {
    $this->role->validate(Uuid::fromString($this->clientUuid), new DateTimeImmutable($moment));

    expect(true)->toBeTrue();
})->with([
    'day before' => '2030-05-19 23:59:59 UTC',
    'start of the expiration day' => '2030-05-20 00:00:00 UTC',
    'end of the expiration day' => '2030-05-20 23:59:59 UTC',
    'expiration day in UTC from another timezone' => '2030-05-21 01:00:00 +03:00',
]);

it('rejects an expired driver license', function (string $moment) {
    $this->role->validate(Uuid::fromString($this->clientUuid), new DateTimeImmutable($moment));
})->with([
    'start of the next day' => '2030-05-21 00:00:00 UTC',
    'next day in UTC from another timezone' => '2030-05-20 22:00:00 -03:00',
])->throws(
    RentalDomainException::class,
    RentalError::DRIVER_LICENSE_EXPIRED->message(),
    RentalError::DRIVER_LICENSE_EXPIRED->value,
);
