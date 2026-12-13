<?php

declare(strict_types=1);

use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can show a rental by uuid', function () {
    authenticateApi();
    /** @var Rental $rental */
    $rental = Rental::factory()->create();

    $response = $this->getJson("/api/rentals/{$rental->uuid}");

    $response->assertOk()
        ->assertJsonPath('data.uuid', fn ($uuid) => Str::isUuid($uuid))
        ->assertJsonMissingPath('data.id');
});

it('returns 404 when rental is not found', function () {
    authenticateApi();
    $response = $this->getJson('/api/rentals/'.(string) Str::uuid());

    assertDomainNotFound($response, 'rental', 7017);
});

it('returns 401 when showing a rental without authentication', function () {
    $rental = Rental::factory()->create();
    $response = $this->getJson("/api/rentals/{$rental->uuid}");
    $response->assertStatus(401);
});

it('shows the lifecycle data of a returned rental charging the real days', function () {
    authenticateApi();
    $rental = Rental::factory()->returned(initialKm: 1000, finalKm: 1350)->create([
        'day_price_cents' => 5000,
        'start_date' => '2026-03-10 10:00:00',
        'end_date' => '2026-03-12 10:00:00',
        'picked_up_at' => '2026-03-10 10:15:00',
        'returned_at' => '2026-03-13 09:00:00',
    ]);

    $response = $this->getJson("/api/rentals/{$rental->uuid}");

    $response->assertOk()
        ->assertJsonPath('data.status', 'returned')
        ->assertJsonPath('data.initialKm', 1000)
        ->assertJsonPath('data.pickedUpAt', '2026-03-10 10:15:00')
        ->assertJsonPath('data.finalKm', 1350)
        ->assertJsonPath('data.returnedAt', '2026-03-13 09:00:00')
        ->assertJsonPath('data.totalPriceCents', 15000);
});
