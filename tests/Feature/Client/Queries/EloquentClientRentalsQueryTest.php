<?php

declare(strict_types=1);

use App\Core\Client\Domain\Queries\ClientRentalsQueryInterface;
use App\Models\Client;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('tells whether a client has rentals', function () {
    $rental = Rental::factory()->create();
    $clientWithoutRentals = Client::factory()->create();
    $query = app(ClientRentalsQueryInterface::class);

    expect($query->hasRentals($rental->client_uuid))->toBeTrue()
        ->and($query->hasRentals($clientWithoutRentals->uuid))->toBeFalse();
});
