<?php

declare(strict_types=1);

use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('cancels a reservation', function () {
    authenticateApi();
    $rental = Rental::factory()->create();

    $response = $this->postJson("/api/rentals/{$rental->uuid}/cancel");

    $response->assertOk()->assertJsonPath('data.status', 'canceled');
    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid, 'status' => 'canceled']);
});

it('does not cancel a rental that is not reserved', function (string $state) {
    authenticateApi();
    $rental = Rental::factory()->{$state}()->create();

    $response = $this->postJson("/api/rentals/{$rental->uuid}/cancel");

    $response->assertStatus(409)
        ->assertJsonPath('code', 'CANNOT_CANCEL')
        ->assertJsonPath('app_code', 7013);
    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid, 'status' => $rental->status]);
})->with(['active', 'returned', 'canceled']);

it('returns 404 when canceling an unknown rental', function () {
    authenticateApi();

    assertDomainNotFound($this->postJson('/api/rentals/11111111-1111-4111-8111-111111111111/cancel'), 'rental', 7017);
});

it('returns 401 when canceling without authentication', function () {
    $this->postJson('/api/rentals/11111111-1111-4111-8111-111111111111/cancel')->assertUnauthorized();
});
