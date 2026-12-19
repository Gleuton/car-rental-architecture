<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\FilterRentalDTO;
use App\Core\Rental\Application\UseCases\ListRentalsUseCase;
use App\Core\Rental\Domain\Collection\RentalCollection;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Filters\RentalFilter;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Shared\Application\Pagination\PaginatedResult;

beforeEach(function () {
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->useCase = new ListRentalsUseCase($this->repository);

});

it('maps every filter from the DTO to the domain filter', function () {
    $dto = new FilterRentalDTO(
        startDateFrom: '2026-01-01',
        startDateTo: '2026-01-31',
        endDateFrom: '2026-02-01',
        endDateTo: '2026-02-28',
        status: RentalStatus::RETURNED,
        clientUuid: '11111111-1111-4111-8111-111111111111',
        carUuid: '22222222-2222-4222-8222-222222222222',
        orderBy: 'start_date',
        direction: 'desc',
        perPage: 10,
        page: 3,
    );

    $expectedResult = new PaginatedResult(new RentalCollection(), 3, 10, 0, 1);

    $this->repository->shouldReceive('findByFilters')
        ->once()
        ->with(Mockery::on(static fn (RentalFilter $filter): bool => $filter->startDateFrom === '2026-01-01'
            && $filter->startDateTo === '2026-01-31'
            && $filter->endDateFrom === '2026-02-01'
            && $filter->endDateTo === '2026-02-28'
            && $filter->status === RentalStatus::RETURNED
            && $filter->clientUuid === '11111111-1111-4111-8111-111111111111'
            && $filter->carUuid === '22222222-2222-4222-8222-222222222222'
            && $filter->orderBy === 'start_date'
            && $filter->direction === 'desc'
            && $filter->perPage === 10
            && $filter->page === 3))
        ->andReturn($expectedResult);

    $result = $this->useCase->execute($dto);

    expect($result)->toBe($expectedResult);
});

it('lists rentals without filters', function () {
    $dto = new FilterRentalDTO(
        startDateFrom: null,
        startDateTo: null,
        endDateFrom: null,
        endDateTo: null,
        status: null,
        clientUuid: null,
        carUuid: null,
        orderBy: 'created_at',
        direction: 'asc',
        perPage: 15,
        page: 1,
    );

    $expectedResult = new PaginatedResult(new RentalCollection(), 1, 15, 0, 1);

    $this->repository->shouldReceive('findByFilters')
        ->once()
        ->with(Mockery::on(static fn (RentalFilter $filter): bool => $filter->startDateFrom === null
            && $filter->startDateTo === null
            && $filter->endDateFrom === null
            && $filter->endDateTo === null
            && $filter->status === null
            && $filter->clientUuid === null
            && $filter->carUuid === null
            && $filter->orderBy === 'created_at'
            && $filter->direction === 'asc'
            && $filter->perPage === 15
            && $filter->page === 1))
        ->andReturn($expectedResult);

    $result = $this->useCase->execute($dto);

    expect($result)->toBe($expectedResult)
        ->and($result->items)->toBeInstanceOf(RentalCollection::class)
        ->and($result->items->isEmpty())->toBeTrue();
});
