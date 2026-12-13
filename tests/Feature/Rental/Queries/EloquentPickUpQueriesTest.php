<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\CarMileageQueryInterface;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reads the current km of the car', function () {
    $car = Car::factory()->create(['km' => 15320]);

    expect(app(CarMileageQueryInterface::class)->currentKm(Uuid::fromString($car->uuid)))->toBe(15320);
});

it('fails reading the km of an unknown car', function () {
    app(CarMileageQueryInterface::class)->currentKm(Uuid::fromString('11111111-1111-4111-8111-111111111111'));
})->throws(RentalDomainException::class, RentalError::CAR_NOT_FOUND->message());

it('reads the driver license expiration date of the client', function () {
    $client = Client::factory()->create(['driver_license_expires_at' => '2030-05-20']);

    expect(app(ClientDriverLicenseQueryInterface::class)->driverLicenseExpirationOf(Uuid::fromString($client->uuid)))->toBe('2030-05-20');
});

it('fails reading the driver license of an unknown client', function () {
    app(ClientDriverLicenseQueryInterface::class)->driverLicenseExpirationOf(Uuid::fromString('11111111-1111-4111-8111-111111111111'));
})->throws(RentalDomainException::class, RentalError::CLIENT_NOT_FOUND->message());
