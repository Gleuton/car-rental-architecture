<?php

declare(strict_types=1);

use App\Models\Car;
use App\Models\Client;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can update rental data', function () {
    authenticateApi();

    /** @var Rental $rental */
    $rental = Rental::factory()->create([
        'day_price_cents' => 5000,
        'start_date' => '2026-03-01 08:00:00',
        'end_date' => '2026-03-05 08:00:00',
        'initial_km' => 1000,
        'final_km' => 1500,
    ]);

    $response = $this->putJson('/api/rentals/'.$rental->uuid, [
        'day_price_cents' => 7000,
        'start_date' => '2026-03-10 08:00:00',
        'end_date' => '2026-03-12 08:00:00',
        'initial_km' => 2000,
        'final_km' => 2200,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.uuid', fn ($uuid) => Str::isUuid($uuid))
        ->assertJsonPath('data.dayPriceCents', 7000)
        ->assertJsonPath('data.startDate', '2026-03-10 08:00:00')
        ->assertJsonPath('data.endDate', '2026-03-12 08:00:00')
        ->assertJsonPath('data.initialKm', 2000)
        ->assertJsonPath('data.finalKm', 2200)
        ->assertJsonPath('data.totalPriceCents', 14000)
        ->assertJsonMissingPath('data.id');

    $this->assertDatabaseHas('rentals', [
        'uuid' => $rental->uuid,
        'car_uuid' => $rental->car->uuid,
        'client_uuid' => $rental->client->uuid,
        'day_price_cents' => 7000,
        'start_date' => '2026-03-10 08:00:00',
        'end_date' => '2026-03-12 08:00:00',
        'initial_km' => 2000,
        'final_km' => 2200,
    ]);
});

it('can partially update rental data', function () {
    authenticateApi();

    /** @var Rental $rental */
    $rental = Rental::factory()->create([
        'day_price_cents' => 5000,
        'start_date' => '2026-03-01 08:00:00',
        'end_date' => '2026-03-05 08:00:00',
    ]);

    $response = $this->putJson('/api/rentals/'.$rental->uuid, [
        'day_price_cents' => 8000,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.dayPriceCents', 8000)
        ->assertJsonPath('data.startDate', '2026-03-01 08:00:00')
        ->assertJsonPath('data.endDate', '2026-03-05 08:00:00')
        ->assertJsonPath('data.totalPriceCents', 32000);
});

it('recalculates the total when only the period changes', function () {
    authenticateApi();

    /** @var Rental $rental */
    $rental = Rental::factory()->create([
        'day_price_cents' => 5000,
        'start_date' => '2026-03-01 08:00:00',
        'end_date' => '2026-03-05 08:00:00',
    ]);

    $response = $this->putJson('/api/rentals/'.$rental->uuid, [
        'end_date' => '2026-03-02 09:00:00',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.dayPriceCents', 5000)
        ->assertJsonPath('data.totalPriceCents', 10000);
});

it('can update rental using car_uuid and client_uuid', function () {
    authenticateApi();

    /** @var Rental $rental */
    $rental = Rental::factory()->create();
    /** @var Car $newCar */
    $newCar = Car::factory()->available()->create();
    /** @var Client $newClient */
    $newClient = Client::factory()->create();

    $response = $this->putJson('/api/rentals/'.$rental->uuid, [
        'car_uuid' => $newCar->uuid,
        'client_uuid' => $newClient->uuid,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.carUuid', $newCar->uuid)
        ->assertJsonPath('data.clientUuid', $newClient->uuid);

    $this->assertDatabaseHas('rentals', [
        'uuid' => $rental->uuid,
        'car_uuid' => $newCar->uuid,
        'client_uuid' => $newClient->uuid,
    ]);
});

it('returns 404 when updating non-existent rental', function () {
    authenticateApi();

    $response = $this->putJson('/api/rentals/'.(string) Str::uuid(), [
        'day_price_cents' => 7000,
    ]);

    $response->assertStatus(404);
});

it('returns validation error for invalid update payload', function () {
    authenticateApi();

    /** @var Rental $rental */
    $rental = Rental::factory()->create();

    $response = $this->putJson('/api/rentals/'.$rental->uuid, [
        'start_date' => 'invalid-date',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['start_date']);
});

it('returns 401 when updating a rental without authentication', function () {
    $rental = Rental::factory()->create();
    $response = $this->putJson('/api/rentals/'.$rental->uuid, ['day_price_cents' => 7000]);
    $response->assertStatus(401);
});

function rentalOfUnavailableCarFromTenToNoon(): Rental
{
    return Rental::factory()->create([
        'car_uuid' => Car::factory()->unavailable()->create()->uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
        'initial_km' => 1000,
        'final_km' => 1500,
    ]);
}

it('rejects an update that breaks a business rule', function (Closure $changedFieldsFor, string $expectedCode, int $expectedAppCode) {
    authenticateApi();
    $rental = rentalOfUnavailableCarFromTenToNoon();

    $response = $this->putJson('/api/rentals/'.$rental->uuid, $changedFieldsFor($rental));

    $response->assertStatus(409)
        ->assertJsonPath('type', 'DOMAIN_ERROR')
        ->assertJsonPath('domain', 'rental')
        ->assertJsonPath('code', $expectedCode)
        ->assertJsonPath('app_code', $expectedAppCode);

    $this->assertDatabaseHas('rentals', [
        'uuid' => $rental->uuid,
        'car_uuid' => $rental->car_uuid,
        'client_uuid' => $rental->client_uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
    ]);
})->with([
    'client does not exist' => [
        fn (Rental $rental): array => ['client_uuid' => '22222222-2222-4222-8222-222222222222'],
        'CLIENT_NOT_FOUND',
        7008,
    ],
    'car does not exist' => [
        fn (Rental $rental): array => ['car_uuid' => '11111111-1111-4111-8111-111111111111'],
        'CAR_NOT_FOUND',
        7007,
    ],
    'car is not available' => [
        fn (Rental $rental): array => ['car_uuid' => Car::factory()->unavailable()->create()->uuid],
        'CAR_UNAVAILABLE',
        7009,
    ],
    'new car is rented within two hours' => [
        function (Rental $rental): array {
            $otherCar = Car::factory()->available()->create();
            Rental::factory()->create([
                'car_uuid' => $otherCar->uuid,
                'start_date' => '2026-03-10 13:00:00',
                'end_date' => '2026-03-10 15:00:00',
            ]);

            return ['car_uuid' => $otherCar->uuid];
        },
        'CAR_ALREADY_RENTED_IN_PERIOD',
        7010,
    ],
]);

it('requires at least two hours between the updated period and other rentals of the car', function (string $endDate, int $expectedStatus) {
    authenticateApi();
    $rental = rentalOfUnavailableCarFromTenToNoon();
    Rental::factory()->create([
        'car_uuid' => $rental->car_uuid,
        'start_date' => '2026-03-10 18:00:00',
        'end_date' => '2026-03-10 20:00:00',
    ]);

    $response = $this->putJson('/api/rentals/'.$rental->uuid, ['end_date' => $endDate]);

    $response->assertStatus($expectedStatus);
})->with([
    'ends exactly two hours before the next rental' => ['2026-03-10 16:00:00', 200],
    'ends one second short of two hours before the next rental' => ['2026-03-10 16:00:01', 409],
    'ends inside the next rental' => ['2026-03-10 19:00:00', 409],
]);

it('keeps updating a rental whose car became unavailable when the car does not change', function () {
    authenticateApi();
    $rental = rentalOfUnavailableCarFromTenToNoon();

    $response = $this->putJson('/api/rentals/'.$rental->uuid, [
        'car_uuid' => $rental->car_uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
        'initial_km' => 1100,
        'final_km' => 1600,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.initialKm', 1100)
        ->assertJsonPath('data.finalKm', 1600);
});
