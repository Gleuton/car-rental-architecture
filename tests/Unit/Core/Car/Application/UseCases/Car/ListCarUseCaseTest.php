<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\Car\ListCarDTO;
use App\Core\Car\Application\UseCases\Car\ListCarUseCase;
use App\Core\Car\Domain\Filters\CarFilter;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Shared\Application\Pagination\PaginatedResult;

it('lists cars successfully', function () {

    $dto = new ListCarDTO(
        licensePlate: 'ABC-1234',
        orderBy: 'license_plate',
        direction: 'asc',
        perPage: 15,
        page: 1,
    );

    $repository = Mockery::mock(CarRepositoryInterface::class);
    $paginatedResult = Mockery::mock(PaginatedResult::class);
    $paginatedResult->items = [];
    $paginatedResult->perPage = 15;
    $paginatedResult->total = 0;
    $paginatedResult->page = 1;
    $paginatedResult->lastPage = 1;

    $repository->shouldReceive('listCars')
        ->once()
        ->with(Mockery::on(static function (CarFilter $filter) {
            return $filter->licensePlate === 'ABC-1234' &&
                   $filter->orderBy === 'license_plate' &&
                   $filter->direction === 'asc' &&
                   $filter->perPage === 15 &&
                   $filter->page === 1;
        }))
        ->andReturn($paginatedResult);

    $useCase = new ListCarUseCase($repository);
    $result = $useCase->execute($dto);

    expect($result)->toBeInstanceOf(PaginatedResult::class)
        ->and($result->items)->toBe([])
        ->and($result->page)->toBe(1)
        ->and($result->perPage)->toBe(15)
        ->and($result->total)->toBe(0)
        ->and($result->lastPage)->toBe(1);
});

it('lists cars successfully with page', function () {

    $dto = new ListCarDTO(
        licensePlate: null,
        orderBy: 'created_at',
        direction: 'desc',
        perPage: 10,
        page: 2,
    );

    $repository = Mockery::mock(CarRepositoryInterface::class);
    $paginatedResult = Mockery::mock(PaginatedResult::class);
    $paginatedResult->items = [];
    $paginatedResult->perPage = 10;
    $paginatedResult->total = 0;
    $paginatedResult->page = 2;
    $paginatedResult->lastPage = 1;

    $repository->shouldReceive('listCars')
        ->once()
        ->with(Mockery::on(static function (CarFilter $filter) {
            return $filter->licensePlate === null &&
                   $filter->orderBy === 'created_at' &&
                   $filter->direction === 'desc' &&
                   $filter->perPage === 10 &&
                   $filter->page === 2;
        }))
        ->andReturn($paginatedResult);

    $useCase = new ListCarUseCase($repository);
    $result = $useCase->execute($dto);

    expect($result)->toBeInstanceOf(PaginatedResult::class)
        ->and($result->items)->toBe([])
        ->and($result->page)->toBe(2)
        ->and($result->perPage)->toBe(10)
        ->and($result->total)->toBe(0)
        ->and($result->lastPage)->toBe(1);
});
