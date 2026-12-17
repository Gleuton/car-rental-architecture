<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Events\CarPickedUp;
use App\Models\Car;
use App\Models\Client;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function reservationForPickUp(bool $carInTheYard = true, string $driverLicenseExpiresAt = '2031-01-01'): Rental
{
    $car = Car::factory()->create(['is_available' => $carInTheYard, 'km' => 15320]);
    $client = Client::factory()->create(['driver_license_expires_at' => $driverLicenseExpiresAt]);

    return Rental::factory()->create([
        'car_uuid' => $car->uuid,
        'client_uuid' => $client->uuid,
        'start_date' => '2030-05-10 10:00:00',
        'end_date' => '2030-05-12 10:00:00',
    ]);
}

beforeEach(function () {
    $this->travelTo(new DateTimeImmutable('2030-05-10 10:15:00 UTC'));
});

it('picks up the car of a reservation', function () {
    authenticateApi();
    $rental = reservationForPickUp();

    $response = $this->postJson("/api/rentals/{$rental->uuid}/pick-up");

    $response->assertOk()
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.initialKm', 15320)
        ->assertJsonPath('data.pickedUpAt', '2030-05-10 10:15:00')
        ->assertJsonPath('data.finalKm', null);

    $this->assertDatabaseHas('rentals', [
        'uuid' => $rental->uuid,
        'status' => 'active',
        'initial_km' => 15320,
        'picked_up_at' => '2030-05-10 10:15:00',
    ]);
    $this->assertDatabaseHas('cars', ['uuid' => $rental->car_uuid, 'is_available' => false, 'km' => 15320]);
});

it('keeps the reservation and the car untouched when reacting to the pick-up fails', function () {
    authenticateApi();
    $rental = reservationForPickUp();
    Event::listen(CarPickedUp::class, static fn (): never => throw new RuntimeException('listener failed'));

    $this->postJson("/api/rentals/{$rental->uuid}/pick-up")->assertServerError();

    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid, 'status' => 'reserved', 'initial_km' => null, 'picked_up_at' => null]);
    $this->assertDatabaseHas('cars', ['uuid' => $rental->car_uuid, 'is_available' => true]);
});

it('picks up with a driver license that expires on the same day', function () {
    authenticateApi();
    $rental = reservationForPickUp(driverLicenseExpiresAt: '2030-05-10');

    $this->postJson("/api/rentals/{$rental->uuid}/pick-up")->assertOk();
});

it('does not pick up a rental that breaks a rule', function (Closure $rentalFactory, string $expectedCode, int $expectedAppCode) {
    authenticateApi();
    $rental = $rentalFactory();
    $carWasAvailable = $rental->car->is_available;

    $response = $this->postJson("/api/rentals/{$rental->uuid}/pick-up");

    $response->assertStatus(409)
        ->assertJsonPath('domain', 'rental')
        ->assertJsonPath('code', $expectedCode)
        ->assertJsonPath('app_code', $expectedAppCode);

    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid, 'status' => $rental->status]);
    $this->assertDatabaseHas('cars', ['uuid' => $rental->car_uuid, 'is_available' => $carWasAvailable]);
})->with([
    'car is not in the yard' => [fn () => reservationForPickUp(carInTheYard: false), 'CAR_UNAVAILABLE', 7009],
    'driver license expired the day before' => [fn () => reservationForPickUp(driverLicenseExpiresAt: '2030-05-09'), 'DRIVER_LICENSE_EXPIRED', 7016],
    'rental is already active' => [fn () => Rental::factory()->active()->create(), 'CANNOT_PICK_UP', 7011],
    'rental is canceled' => [fn () => Rental::factory()->canceled()->create(), 'CANNOT_PICK_UP', 7011],
]);

it('returns 404 when picking up an unknown rental', function () {
    authenticateApi();

    assertDomainNotFound($this->postJson('/api/rentals/11111111-1111-4111-8111-111111111111/pick-up'), 'rental', 7017);
});

it('returns 401 when picking up without authentication', function () {
    $rental = reservationForPickUp();

    $this->postJson("/api/rentals/{$rental->uuid}/pick-up")->assertUnauthorized();
});

it('returns 404 when picking up a rental whose uuid is malformed', function () {
    authenticateApi();

    assertDomainNotFound($this->postJson('/api/rentals/not-a-uuid/pick-up'), 'rental', 7017);
});
