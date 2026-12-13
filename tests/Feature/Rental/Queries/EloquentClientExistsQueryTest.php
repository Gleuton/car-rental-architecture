<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Rental\Infra\Queries\EloquentClientExistsQuery;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clientQuery = app(ClientExistsQueryInterface::class);
});

it('is bound to the eloquent implementation', function () {
    expect($this->clientQuery)->toBeInstanceOf(EloquentClientExistsQuery::class);
});

it('tells whether a client exists', function () {
    $client = Client::factory()->create();

    expect($this->clientQuery->exists(Uuid::fromString($client->uuid)))->toBeTrue()
        ->and($this->clientQuery->exists(Uuid::fromString('22222222-2222-4222-8222-222222222222')))->toBeFalse();
});
