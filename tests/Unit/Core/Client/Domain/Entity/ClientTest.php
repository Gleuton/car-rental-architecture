<?php

declare(strict_types=1);

use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Shared\Domain\ValueObjects\Uuid;

const TEST_CLIENT_UUID = '11111111-1111-4111-8111-111111111111';

it('can create a Client instance with the given uuid', function () {
    $name = ClientName::fromString('John Doe');

    $client = Client::new(Uuid::fromString(TEST_CLIENT_UUID), $name);

    expect($client->name)->toBe($name)
        ->and($client->uuid)->toBe(TEST_CLIENT_UUID);
});

it('can restore a Client instance with uuid', function () {
    $name = ClientName::fromString('John Doe');

    $client = Client::restore($name, TEST_CLIENT_UUID);

    expect($client->name)->toBe($name)
        ->and($client->uuid)->toBe(TEST_CLIENT_UUID);
});

it('can update client name keeping same uuid', function () {
    $client = Client::restore(ClientName::fromString('John Doe'), TEST_CLIENT_UUID);
    $newName = ClientName::fromString('John Updated');

    $updated = $client->update($newName);

    expect($updated->name)->toBe($newName)
        ->and($updated->uuid)->toBe(TEST_CLIENT_UUID);
});

it('keeps current name when update receives null', function () {
    $name = ClientName::fromString('John Doe');
    $client = Client::restore($name, TEST_CLIENT_UUID);

    $updated = $client->update(null);

    expect($updated->name)->toBe($name)
        ->and($updated->uuid)->toBe(TEST_CLIENT_UUID);
});
