<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\CarModel\CarModelUuidDTO;
use App\Core\Car\Application\UseCases\CarModel\DeleteCarModelUseCase;
use App\Core\Car\Domain\Entity\CarModel;
use App\Core\Car\Domain\Errors\CarModelError;
use App\Core\Car\Domain\Exceptions\CarModelDomainException;
use App\Core\Car\Domain\Exceptions\CarModelNotFoundException;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Car\Domain\Roles\CarModelWithoutCarsRole;
use App\Core\Shared\Domain\Storage\FileStorageInterface;

function carModelWithoutCarsRole(bool $hasCars): CarModelWithoutCarsRole
{
    $carRepository = Mockery::mock(CarRepositoryInterface::class);
    $carRepository->shouldReceive('existsByCarModelUuid')->andReturn($hasCars);

    return new CarModelWithoutCarsRole($carRepository);
}

it('deletes a car model successfully', function () {
    $uuid = '11111111-1111-4111-8111-111111111111';
    $dto = CarModelUuidDTO::fromUuid($uuid);

    $carModel = CarModel::restore(
        brandUuid: '22222222-2222-4222-8222-222222222222',
        name: 'Corolla',
        image: 'car_models/corolla.png',
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
        uuid: $uuid,
    );

    $repository = Mockery::mock(CarModelRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')
        ->with($uuid)
        ->once()
        ->andReturn($carModel);

    $repository->shouldReceive('deleteByUuid')
        ->with($uuid)
        ->once();

    $storage = Mockery::mock(FileStorageInterface::class);
    $storage->shouldReceive('delete')
        ->with('car_models/corolla.png')
        ->once();

    $useCase = new DeleteCarModelUseCase($repository, $storage, carModelWithoutCarsRole(hasCars: false));
    $useCase->execute($dto);

    expect(true)->toBeTrue();
});

it('propagates exception when car model is not found during delete', function () {
    $uuid = '99999999-9999-4999-8999-999999999999';
    $dto = CarModelUuidDTO::fromUuid($uuid);

    $repository = Mockery::mock(CarModelRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')
        ->with($uuid)
        ->once()
        ->andThrow(new CarModelNotFoundException());

    $storage = Mockery::mock(FileStorageInterface::class);

    $useCase = new DeleteCarModelUseCase($repository, $storage, carModelWithoutCarsRole(hasCars: false));

    expect(fn () => $useCase->execute($dto))
        ->toThrow(CarModelNotFoundException::class);
});

it('does not delete the image nor the car model when it has cars', function () {
    $uuid = '11111111-1111-4111-8111-111111111111';
    $repository = Mockery::mock(CarModelRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->andReturn(CarModel::restore(
        brandUuid: '22222222-2222-4222-8222-222222222222',
        name: 'Corolla',
        image: 'car_models/corolla.png',
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
        uuid: $uuid,
    ));
    $repository->shouldNotReceive('deleteByUuid');
    $storage = Mockery::mock(FileStorageInterface::class);
    $storage->shouldNotReceive('delete');

    (new DeleteCarModelUseCase($repository, $storage, carModelWithoutCarsRole(hasCars: true)))->execute(CarModelUuidDTO::fromUuid($uuid));
})->throws(CarModelDomainException::class, CarModelError::HAS_CARS->message());
