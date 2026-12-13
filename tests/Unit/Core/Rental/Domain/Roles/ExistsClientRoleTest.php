<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Rental\Domain\Roles\ExistsClientRole;

beforeEach(function () {
    $this->clientUuid = '22222222-2222-4222-8222-222222222222';
    $this->clientQuery = Mockery::mock(ClientExistsQueryInterface::class);
    $this->role = new ExistsClientRole($this->clientQuery);
});

it('accepts a client that exists', function () {
    $this->clientQuery->shouldReceive('exists')
        ->with($this->clientUuid)
        ->once()
        ->andReturn(true);

    $this->role->validate($this->clientUuid);

    expect(true)->toBeTrue();
});

it('rejects a client that does not exist', function () {
    $this->clientQuery->shouldReceive('exists')
        ->with($this->clientUuid)
        ->once()
        ->andReturn(false);

    $this->role->validate($this->clientUuid);
})->throws(
    RentalDomainException::class,
    RentalError::CLIENT_NOT_FOUND->message(),
    RentalError::CLIENT_NOT_FOUND->value,
);
