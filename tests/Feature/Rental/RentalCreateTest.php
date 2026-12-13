<?php

declare(strict_types=1);

use App\Models\Car;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can create a Rental', function () {
    authenticateApi();
    /** @var Client $cliente */
    $cliente = Client::factory()->create();
    /** @var Car $car */
    $car = Car::factory()->create();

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
    $car = Car::factory()->create();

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
    $car = Car::factory()->create();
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
        'car_uuid' => Car::factory()->create()->uuid,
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

it('rejects a negative day price with a domain error', function () {
    authenticateApi();

    $response = $this->postJson('/api/rentals', [
        'client_uuid' => Client::factory()->create()->uuid,
        'car_uuid' => Car::factory()->create()->uuid,
        'start_date' => '2026-03-09 10:00:00',
        'end_date' => '2026-03-10 10:00:00',
        'day_price_cents' => -1,
        'initial_km' => 1000,
        'final_km' => 1500,
    ]);

    $response->assertStatus(409)
        ->assertJsonPath('domain', 'shared')
        ->assertJsonPath('code', 'NEGATIVE_MONEY')
        ->assertJsonPath('app_code', 1002);

    $this->assertDatabaseCount('rentals', 0);
});
