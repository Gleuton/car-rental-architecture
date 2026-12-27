<?php

declare(strict_types=1);

use App\Core\Client\Domain\Collection\ClientCollection;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;

beforeEach(function () {
    $this->makeClient = static fn (string $uuid, string $email): Client => Client::restore(
        name: ClientName::fromString('John Doe'),
        cpf: Cpf::fromString('529.982.247-25'),
        email: Email::fromString($email),
        phone: null,
        driverLicense: DriverLicense::from('12345678901', '2030-05-20'),
        uuid: $uuid,
    );

    $this->firstClient = ($this->makeClient)('11111111-1111-4111-8111-111111111111', 'john@example.com');
    $this->secondClient = ($this->makeClient)('22222222-2222-4222-8222-222222222222', 'jane@example.com');
});

it('creates a collection with the given clients in order', function () {
    $collection = new ClientCollection([$this->firstClient, $this->secondClient]);

    expect($collection)->toHaveCount(2)
        ->and($collection->all())->toBe([$this->firstClient, $this->secondClient]);
});

it('creates an empty collection by default', function () {
    $collection = new ClientCollection();

    expect($collection->isEmpty())->toBeTrue()
        ->and($collection)->toHaveCount(0)
        ->and($collection->all())->toBe([]);
});

it('is not empty when it has clients', function () {
    $collection = new ClientCollection([$this->firstClient]);

    expect($collection->isEmpty())->toBeFalse();
});

it('appends a client and returns the same collection', function () {
    $collection = new ClientCollection([$this->firstClient]);

    $result = $collection->add($this->secondClient);

    expect($result)->toBe($collection)
        ->and($collection->all())->toBe([$this->firstClient, $this->secondClient]);
});

it('rejects a non-client item in the constructor', function () {
    new ClientCollection([$this->firstClient, 'not a client']);
})->throws(InvalidArgumentException::class, 'Invalid client');

it('rejects a non-client item when adding', function () {
    (new ClientCollection())->add(new stdClass());
})->throws(InvalidArgumentException::class, 'Invalid client');

it('iterates over the clients in order', function () {
    $collection = new ClientCollection([$this->firstClient, $this->secondClient]);

    expect(iterator_to_array($collection))->toBe([$this->firstClient, $this->secondClient]);
});
