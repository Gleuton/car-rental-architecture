<?php

declare(strict_types=1);

use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can delete a rental', function () {
    authenticateApi();
    /** @var Rental $rental */
    $rental = Rental::factory()->create();

    $response = $this->deleteJson('/api/rentals/'.$rental->uuid);

    $response->assertStatus(204);

    $this->assertDatabaseMissing('rentals', [
        'uuid' => $rental->uuid,
    ]);
});

it('returns 404 when deleting a non-existent rental', function () {
    authenticateApi();
    $response = $this->deleteJson('/api/rentals/'.(string) Str::uuid());

    assertDomainNotFound($response, 'rental', 7017);
});

it('returns 401 when deleting a rental without authentication', function () {
    $rental = Rental::factory()->create();
    $response = $this->deleteJson('/api/rentals/'.$rental->uuid);
    $response->assertStatus(401);
});

it('does not delete an active rental', function () {
    authenticateApi();
    $rental = Rental::factory()->active()->create();

    $response = $this->deleteJson("/api/rentals/{$rental->uuid}");

    $response->assertStatus(409)
        ->assertJsonPath('code', 'CANNOT_DELETE_ACTIVE')
        ->assertJsonPath('app_code', 7015);
    $this->assertDatabaseHas('rentals', ['uuid' => $rental->uuid]);
});
