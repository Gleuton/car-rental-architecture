<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Queries\ClientRentalsQueryInterface;
use App\Core\Client\Domain\Roles\ClientWithoutRentalsRole;

beforeEach(function () {
    $this->clientUuid = '11111111-1111-4111-8111-111111111111';
    $this->rentalsQuery = Mockery::mock(ClientRentalsQueryInterface::class);
    $this->role = new ClientWithoutRentalsRole($this->rentalsQuery);
});

it('accepts a client without rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->clientUuid)->once()->andReturn(false);

    $this->role->validate($this->clientUuid);

    expect(true)->toBeTrue();
});

it('rejects a client with rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->clientUuid)->andReturn(true);

    $this->role->validate($this->clientUuid);
})->throws(ClientDomainException::class, ClientError::HAS_RENTALS->message(), ClientError::HAS_RENTALS->value);
