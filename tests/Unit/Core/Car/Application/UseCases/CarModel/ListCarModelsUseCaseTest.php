<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\CarModel\FilterCarModelDTO;
use App\Core\Car\Application\UseCases\CarModel\ListCarModelsUseCase;
use App\Core\Car\Domain\Filters\CarModelFilter;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;
use App\Core\Shared\Application\Pagination\PaginatedResult;

it('lists car models successfully', function () {

    $dto = new FilterCarModelDTO(
        search: 'Corolla',
        brandUuid: null,
        orderBy: 'name',
        direction: 'asc',
        perPage: 15,
        page: 1,
    );

    $repository = Mockery::mock(CarModelRepositoryInterface::class);
    $paginatedResult = Mockery::mock(PaginatedResult::class);
    $paginatedResult->items = [];
    $paginatedResult->perPage = 15;
    $paginatedResult->total = 0;
    $paginatedResult->page = 1;
    $paginatedResult->lastPage = 1;

    $repository->shouldReceive('findByFilters')
        ->once()
        ->with(Mockery::on(static function (CarModelFilter $filter) {
            return $filter->search === 'Corolla' &&
                   $filter->orderBy === 'name' &&
                   $filter->direction === 'asc' &&
                   $filter->perPage === 15 &&
                   $filter->page === 1;
        }))
        ->andReturn($paginatedResult);

    $useCase = new ListCarModelsUseCase($repository);
    $result = $useCase->execute($dto);

    expect($result)->toBeInstanceOf(PaginatedResult::class)
        ->and($result->items)->toBe([])
        ->and($result->page)->toBe(1)
        ->and($result->perPage)->toBe(15)
        ->and($result->total)->toBe(0)
        ->and($result->lastPage)->toBe(1);
});

it('lists car models successfully with page', function () {

    $dto = new FilterCarModelDTO(
        search: 'Civic',
        brandUuid: null,
        orderBy: 'name',
        direction: 'desc',
        perPage: 10,
        page: 2,
    );

    $repository = Mockery::mock(CarModelRepositoryInterface::class);
    $paginatedResult = Mockery::mock(PaginatedResult::class);
    $paginatedResult->items = [];
    $paginatedResult->perPage = 10;
    $paginatedResult->total = 0;
    $paginatedResult->page = 2;
    $paginatedResult->lastPage = 1;

    $repository->shouldReceive('findByFilters')
        ->once()
        ->with(Mockery::on(static function (CarModelFilter $filter) {
            return $filter->search === 'Civic' &&
                $filter->orderBy === 'name' &&
                $filter->direction === 'desc' &&
                $filter->perPage === 10 &&
                $filter->page === 2;
        }))
        ->andReturn($paginatedResult);

    $useCase = new ListCarModelsUseCase($repository);
    $result = $useCase->execute($dto);

    expect($result)->toBeInstanceOf(PaginatedResult::class)
        ->and($result->items)->toBe([])
        ->and($result->page)->toBe(2)
        ->and($result->perPage)->toBe(10)
        ->and($result->total)->toBe(0)
        ->and($result->lastPage)->toBe(1);
});
