<?php

declare(strict_types=1);

use App\Models\Car;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can delete a car', function () {
    authenticateApi();
    /** @var Car $car */
    $car = Car::factory()->create();

    $response = $this->deleteJson('/api/cars/'.$car->uuid);

    $response->assertStatus(204);

    $this->assertDatabaseMissing('cars', [
        'uuid' => $car->uuid,
    ]);
});

it('returns 404 when deleting a non-existent car', function () {
    authenticateApi();
    $response = $this->deleteJson('/api/cars/'.(string) Str::uuid());

    assertDomainNotFound($response, 'car', 6008);
});

it('returns 401 when deleting a car without authentication', function () {
    $car = Car::factory()->create();
    $response = $this->deleteJson('/api/cars/'.$car->uuid);
    $response->assertStatus(401);
});

it('does not delete a car with rentals', function () {
    authenticateApi();
    $rental = Rental::factory()->create();

    $response = $this->deleteJson("/api/cars/{$rental->car_uuid}");

    $response->assertStatus(409)
        ->assertJsonPath('domain', 'car')
        ->assertJsonPath('code', 'HAS_RENTALS')
        ->assertJsonPath('app_code', 6012);
    $this->assertDatabaseHas('cars', ['uuid' => $rental->car_uuid]);
});
