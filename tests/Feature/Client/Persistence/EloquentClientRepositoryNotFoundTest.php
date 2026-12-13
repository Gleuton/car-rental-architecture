<?php

declare(strict_types=1);

use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const UNKNOWN_CLIENT_UUID = '11111111-1111-4111-8111-111111111111';

it('throws a domain not found error for an unknown client', function (Closure $action) {
    $action(app(ClientRepositoryInterface::class));
})->with([
    'find' => [fn (ClientRepositoryInterface $repository) => $repository->findByUuid(UNKNOWN_CLIENT_UUID)],
    'delete' => [fn (ClientRepositoryInterface $repository) => $repository->deleteByUuid(UNKNOWN_CLIENT_UUID)],
    'update' => [function (ClientRepositoryInterface $repository) {
        $client = $repository->findByUuid(Client::factory()->create()->uuid);
        Client::query()->whereKey($client->uuid)->delete();
        $repository->update($client);
    }],
])->throws(ClientNotFoundException::class, 'Client not found');
