<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\Car\CarUuidDTO;
use App\Core\Car\Application\UseCases\Car\DeleteCarByUuidUseCase;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Exceptions\CarNotFoundException;
use App\Core\Car\Domain\Queries\CarRentalsQueryInterface;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Car\Domain\Roles\CarWithoutRentalsRole;

beforeEach(function () {
    $this->carUuid = '11111111-1111-4111-8111-111111111111';
    $this->repository = Mockery::mock(CarRepositoryInterface::class);
    $this->rentalsQuery = Mockery::mock(CarRentalsQueryInterface::class);
    $this->useCase = new DeleteCarByUuidUseCase($this->repository, new CarWithoutRentalsRole($this->rentalsQuery));
});

it('deletes a car without rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->carUuid)->andReturn(false);
    $this->repository->shouldReceive('deleteByUuid')->with($this->carUuid)->once();

    $this->useCase->execute(CarUuidDTO::fromUuid($this->carUuid));
});

it('does not delete a car with rentals', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->with($this->carUuid)->andReturn(true);
    $this->repository->shouldNotReceive('deleteByUuid');

    $this->useCase->execute(CarUuidDTO::fromUuid($this->carUuid));
})->throws(CarDomainException::class);

it('propagates the error when the car is not found', function () {
    $this->rentalsQuery->shouldReceive('hasRentals')->andReturn(false);
    $this->repository->shouldReceive('deleteByUuid')->andThrow(new CarNotFoundException());

    $this->useCase->execute(CarUuidDTO::fromUuid($this->carUuid));
})->throws(CarNotFoundException::class);
