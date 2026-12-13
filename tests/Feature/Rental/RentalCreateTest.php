<?php

declare(strict_types=1);

use App\Models\Car;
use App\Models\Client;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can create a Rental', function () {
    authenticateApi();
    /** @var Client $cliente */
    $cliente = Client::factory()->create();
    /** @var Car $car */
    $car = Car::factory()->available()->create();

    $startDate = now()->toDateTime();
    $endDate = now()->addDays(30)->toDateTime();
    $dayPrice = 5000;
    $initialKm = 1000;
    $finalKm = 1500;

    $data = [
        'client_uuid' => $cliente->uuid,
        'car_uuid' => $car->uuid,
        'start_date' => $startDate->format('Y-m-d H:i:s'),
        'end_date' => $endDate->format('Y-m-d H:i:s'),
        'day_price_cents' => $dayPrice,
        'initial_km' => $initialKm,
        'final_km' => $finalKm,
    ];

    $response = $this->postJson('/api/rentals', $data);

    $response->assertStatus(201)
        ->assertJsonPath('data.uuid', fn ($uuid) => Str::isUuid($uuid))
        ->assertJsonPath('data.startDate', $startDate->format('Y-m-d H:i:s'))
        ->assertJsonPath('data.endDate', $endDate->format('Y-m-d H:i:s'))
        ->assertJsonPath('data.dayPriceCents', $dayPrice)
        ->assertJsonPath('data.initialKm', $initialKm)
        ->assertJsonPath('data.finalKm', $finalKm)
        ->assertJsonPath('data.clientUuid', $cliente->uuid)
        ->assertJsonPath('data.carUuid', $car->uuid)
        ->assertJsonMissingPath('data.id');

    $this->assertDatabaseHas('rentals', [
        'client_uuid' => $cliente->uuid,
        'car_uuid' => $car->uuid,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'day_price_cents' => $dayPrice,
        'initial_km' => $initialKm,
        'final_km' => $finalKm,
    ]);

    $rental = DB::table('rentals')->where('client_uuid', $cliente->uuid)->where('car_uuid', $car->uuid)->first();

    expect($rental)->not->toBeNull()
        ->and(Str::isUuid($rental->uuid))->toBeTrue()
        ->and($rental->car_uuid)->toBe($car->uuid)
        ->and($rental->client_uuid)->toBe($cliente->uuid);
});

it('can create a Rental using car_uuid and client_uuid', function () {
    authenticateApi();
    /** @var Client $client */
    $client = Client::factory()->create();
    /** @var Car $car */
    $car = Car::factory()->available()->create();

    $payload = [
        'client_uuid' => $client->uuid,
        'car_uuid' => $car->uuid,
        'start_date' => now()->format('Y-m-d H:i:s'),
        'end_date' => now()->addDay()->format('Y-m-d H:i:s'),
        'day_price_cents' => 3500,
        'initial_km' => 100,
        'final_km' => 160,
    ];

    $response = $this->postJson('/api/rentals', $payload);

    $response->assertStatus(201)
        ->assertJsonPath('data.clientUuid', $client->uuid)
        ->assertJsonPath('data.carUuid', $car->uuid);

    $this->assertDatabaseHas('rentals', [
        'client_uuid' => $client->uuid,
        'car_uuid' => $car->uuid,
    ]);
});

it('returns 401 when creating a rental without authentication', function () {
    $client = Client::factory()->create();
    $car = Car::factory()->available()->create();
    $response = $this->postJson('/api/rentals', [
        'client_uuid' => $client->uuid,
        'car_uuid' => $car->uuid,
        'start_date' => now()->format('Y-m-d H:i:s'),
        'end_date' => now()->addDays(1)->format('Y-m-d H:i:s'),
        'day_price_cents' => 5000,
        'initial_km' => 1000,
        'final_km' => 1500,
    ]);
    $response->assertStatus(401);
});

it('returns the total charging every started day of the period', function (string $endDate, int $expectedTotalCents) {
    authenticateApi();

    $response = $this->postJson('/api/rentals', [
        'client_uuid' => Client::factory()->create()->uuid,
        'car_uuid' => Car::factory()->available()->create()->uuid,
        'start_date' => '2026-03-09 10:00:00',
        'end_date' => $endDate,
        'day_price_cents' => 5000,
        'initial_km' => 1000,
        'final_km' => 1500,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.totalPriceCents', $expectedTotalCents);
})->with([
    'two days and one hour' => ['2026-03-11 11:00:00', 15000],
    'same start and end' => ['2026-03-09 10:00:00', 5000],
    'ten exact days' => ['2026-03-19 10:00:00', 50000],
]);

function validRentalPayload(): array
{
    return [
        'client_uuid' => Client::factory()->create()->uuid,
        'car_uuid' => Car::factory()->available()->create()->uuid,
        'start_date' => '2026-03-09 10:00:00',
        'end_date' => '2026-03-10 10:00:00',
        'day_price_cents' => 5000,
        'initial_km' => 1000,
        'final_km' => 1500,
    ];
}

it('rejects a payload with invalid format before reaching the domain', function (string $field, mixed $invalidValue) {
    authenticateApi();

    $response = $this->postJson('/api/rentals', [...validRentalPayload(), $field => $invalidValue]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([$field]);

    $this->assertDatabaseCount('rentals', 0);
})->with([
    'start date without time' => ['start_date', '2026-03-09'],
    'start date in another format' => ['start_date', '09/03/2026 10:00:00'],
    'end date without time' => ['end_date', '2026-03-10'],
    'end date in another format' => ['end_date', '10/03/2026 10:00:00'],
    'negative day price' => ['day_price_cents', -1],
    'negative initial km' => ['initial_km', -1],
    'negative final km' => ['final_km', -1],
]);

it('accepts zero for day price and mileage', function () {
    authenticateApi();

    $response = $this->postJson('/api/rentals', [
        ...validRentalPayload(),
        'day_price_cents' => 0,
        'initial_km' => 0,
        'final_km' => 0,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.dayPriceCents', 0)
        ->assertJsonPath('data.initialKm', 0)
        ->assertJsonPath('data.finalKm', 0);
});

it('rejects a rental that breaks a business rule', function (Closure $breakRule, string $expectedCode, int $expectedAppCode) {
    authenticateApi();

    $response = $this->postJson('/api/rentals', $breakRule(validRentalPayload()));

    $response->assertStatus(409)
        ->assertJsonPath('type', 'DOMAIN_ERROR')
        ->assertJsonPath('domain', 'rental')
        ->assertJsonPath('code', $expectedCode)
        ->assertJsonPath('app_code', $expectedAppCode);

    $this->assertDatabaseCount('rentals', 0);
})->with([
    'client does not exist' => [
        fn (array $payload): array => [...$payload, 'client_uuid' => '22222222-2222-4222-8222-222222222222'],
        'CLIENT_NOT_FOUND',
        7008,
    ],
    'car does not exist' => [
        fn (array $payload): array => [...$payload, 'car_uuid' => '11111111-1111-4111-8111-111111111111'],
        'CAR_NOT_FOUND',
        7007,
    ],
    'car is not available' => [
        fn (array $payload): array => [...$payload, 'car_uuid' => Car::factory()->unavailable()->create()->uuid],
        'CAR_UNAVAILABLE',
        7009,
    ],
]);

it('requires at least two hours between rentals of the same car', function (string $startDate, string $endDate, int $expectedStatus) {
    authenticateApi();
    $car = Car::factory()->available()->create();
    Rental::factory()->create([
        'car_uuid' => $car->uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
    ]);

    $response = $this->postJson('/api/rentals', [
        ...validRentalPayload(),
        'car_uuid' => $car->uuid,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);

    $response->assertStatus($expectedStatus);
    $this->assertDatabaseCount('rentals', $expectedStatus === 201 ? 2 : 1);
})->with([
    'starts exactly two hours after' => ['2026-03-10 14:00:00', '2026-03-10 16:00:00', 201],
    'starts one second short of two hours after' => ['2026-03-10 13:59:59', '2026-03-10 16:00:00', 409],
    'starts when the other ends' => ['2026-03-10 12:00:00', '2026-03-10 16:00:00', 409],
    'ends exactly two hours before' => ['2026-03-10 06:00:00', '2026-03-10 08:00:00', 201],
    'ends one second short of two hours before' => ['2026-03-10 06:00:00', '2026-03-10 08:00:01', 409],
    'inside the other' => ['2026-03-10 10:30:00', '2026-03-10 11:30:00', 409],
    'containing the other' => ['2026-03-10 09:00:00', '2026-03-10 13:00:00', 409],
]);

it('rejects an overlapping rental with the period conflict error', function () {
    authenticateApi();
    $car = Car::factory()->available()->create();
    Rental::factory()->create([
        'car_uuid' => $car->uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
    ]);

    $response = $this->postJson('/api/rentals', [
        ...validRentalPayload(),
        'car_uuid' => $car->uuid,
        'start_date' => '2026-03-10 11:00:00',
        'end_date' => '2026-03-10 13:00:00',
    ]);

    $response->assertStatus(409)
        ->assertJsonPath('domain', 'rental')
        ->assertJsonPath('code', 'CAR_ALREADY_RENTED_IN_PERIOD')
        ->assertJsonPath('app_code', 7010);
});

it('allows the same period for another car', function () {
    authenticateApi();
    Rental::factory()->create([
        'car_uuid' => Car::factory()->available()->create()->uuid,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
    ]);

    $response = $this->postJson('/api/rentals', [
        ...validRentalPayload(),
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-10 12:00:00',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseCount('rentals', 2);
});
