<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Events\CarReturned;
use App\Models\Car;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function activeRentalToReturn(): Rental
{
    $car = Car::factory()->unavailable()->create(['km' => 15000]);

    return Rental::factory()->active(initialKm: 15000)->create([
        'car_uuid' => $car->uuid,
        'day_price_cents' => 5000,
        'start_date' => '2030-05-10 10:00:00',
        'end_date' => '2030-05-12 10:00:00',
    ]);
}

it('returns the car charging the real days and puts it back in the yard', function (string $returnedAt, int $expectedTotalCents) {
    authenticateApi();
    $rental = activeRentalToReturn();
    $this->travelTo(new DateTimeImmutable($returnedAt.' UTC'));

    $response = $this->postJson("/api/rentals/{$rental->uuid}/return", ['final_km' => 15350]);

    $response->assertOk()
        ->assertJsonPath('data.status', 'returned')
        ->assertJsonPath('data.finalKm', 15350)
        ->assertJsonPath('data.returnedAt', $returnedAt)
        ->assertJsonPath('data.totalPriceCents', $expectedTotalCents);

    $this->assertDatabaseHas('rentals', [
        'uuid' => $rental->uuid,
        'status' => 'returned',
        'final_km' => 15350,
        'returned_at' => $returnedAt,
    ]);
    $this->assertDatabaseHas('cars', ['uuid' => $rental->car_uuid, 'is_available' => true, 'km' => 15350]);
})->with([
    'early return charges the contracted days' => ['2030-05-11 09:00:00', 10000],
    'return at the contracted end' => ['2030-05-12 10:00:00', 10000],
    'late return charges the extra day' => ['2030-05-12 10:00:01', 15000],
]);

it('keeps the rental active and the car out of the yard when reacting to the return fails', function () {
    authenticateApi();
    $rental = activeRentalToReturn();
    Event::listen(CarReturned::class, static fn (): never => throw new RuntimeException('listener failed'));

    $this->postJson("/api/rentals/{$rental->uuid}/return", ['final_km' => 15350])->assertServerError();

    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid, 'status' => 'active', 'final_km' => null, 'returned_at' => null]);
    $this->assertDatabaseHas('cars', ['uuid' => $rental->car_uuid, 'is_available' => false, 'km' => 15000]);
});

it('does not return a rental that breaks a rule', function (Closure $rentalFactory, int $finalKm, string $expectedCode, int $expectedAppCode) {
    authenticateApi();
    $rental = $rentalFactory();

    $response = $this->postJson("/api/rentals/{$rental->uuid}/return", ['final_km' => $finalKm]);

    $response->assertStatus(409)
        ->assertJsonPath('code', $expectedCode)
        ->assertJsonPath('app_code', $expectedAppCode);

    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid, 'status' => $rental->status, 'final_km' => $rental->final_km]);
})->with([
    'final km below the initial km' => [fn () => activeRentalToReturn(), 14999, 'FINAL_KM_LESS_THAN_INITIAL', 7006],
    'rental is only reserved' => [fn () => Rental::factory()->create(), 15350, 'CANNOT_RETURN', 7012],
    'rental is already returned' => [fn () => Rental::factory()->returned()->create(), 15350, 'CANNOT_RETURN', 7012],
]);

it('rejects a return without a valid final km', function (array $payload) {
    authenticateApi();
    $rental = activeRentalToReturn();

    $this->postJson("/api/rentals/{$rental->uuid}/return", $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['final_km']);
})->with([
    'missing' => [[]],
    'negative' => [['final_km' => -1]],
    'not a number' => [['final_km' => 'abc']],
]);

it('returns 404 when returning an unknown rental', function () {
    authenticateApi();

    assertDomainNotFound($this->postJson('/api/rentals/11111111-1111-4111-8111-111111111111/return', ['final_km' => 10]), 'rental', 7017);
});

it('returns 401 when returning without authentication', function () {
    $this->postJson('/api/rentals/11111111-1111-4111-8111-111111111111/return', ['final_km' => 10])->assertUnauthorized();
});

it('returns 404 when returning a rental whose uuid is malformed', function () {
    authenticateApi();

    assertDomainNotFound($this->postJson('/api/rentals/not-a-uuid/return', ['final_km' => 10]), 'rental', 7017);
});
