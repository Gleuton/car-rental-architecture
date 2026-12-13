<?php

declare(strict_types=1);

use App\Core\Client\Application\DTOs\ClientUuidDTO;
use App\Core\Client\Application\UseCases\DeleteClientByUuidUseCase;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Client\Domain\Queries\ClientRentalsQueryInterface;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\ClientWithoutRentalsRole;

beforeEach(function () {
    $this->clientUuid = '11111111-1111-4111-8111-111111111111';
    $this->repository = Mockery::mock(ClientRepositoryInterface::class);
    $this->rentalsQuery = Mockery::mock(ClientRentalsQueryInterface::class);
    $this->useCase = new DeleteClientByUuidUseCase($this->repository, new ClientWithoutRentalsRole($this->rentalsQuery));
});

it('deletes a client without rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->clientUuid)->andReturn(false);
    $this->repository->shouldReceive('deleteByUuid')->with($this->clientUuid)->once();

    $this->useCase->execute(ClientUuidDTO::fromUuid($this->clientUuid));
});

it('does not delete a client with rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->clientUuid)->andReturn(true);
    $this->repository->shouldNotReceive('deleteByUuid');

    $this->useCase->execute(ClientUuidDTO::fromUuid($this->clientUuid));
})->throws(ClientDomainException::class);

it('propagates the error when the client is not found', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->andReturn(false);
    $this->repository->shouldReceive('deleteByUuid')->andThrow(new ClientNotFoundException());

    $this->useCase->execute(ClientUuidDTO::fromUuid($this->clientUuid));
})->throws(ClientNotFoundException::class);
