<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Application\UseCases\CancelRentalUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Money;

const CANCEL_RENTAL_UUID = '11111111-1111-4111-8111-111111111111';

function rentalToCancel(RentalStatus $status): Rental
{
    return Rental::restore(
        '22222222-2222-4222-8222-222222222222',
        '33333333-3333-4333-8333-333333333333',
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2030-05-10 10:00:00', '2030-05-12 10:00:00'),
        $status,
        null,
        null,
        CANCEL_RENTAL_UUID,
    );
}

beforeEach(function () {
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->useCase = new CancelRentalUseCase($this->repository);
});

it('cancels a reservation', function () {
    $this->repository->shouldReceive('findByUuid')->with(CANCEL_RENTAL_UUID)->andReturn(rentalToCancel(RentalStatus::RESERVED));
    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Rental $rental): bool => $rental->uuid->value === CANCEL_RENTAL_UUID
            && $rental->status === RentalStatus::CANCELED))
        ->andReturnArg(0);

    $result = $this->useCase->execute(RentalUuidDTO::fromUuid(CANCEL_RENTAL_UUID));

    expect($result->status)->toBe(RentalStatus::CANCELED);
});

it('does not cancel a rental that is not reserved', function () {
    $this->repository->shouldReceive('findByUuid')->andReturn(rentalToCancel(RentalStatus::CANCELED));
    $this->repository->shouldNotReceive('update');

    $this->useCase->execute(RentalUuidDTO::fromUuid(CANCEL_RENTAL_UUID));
})->throws(RentalDomainException::class, RentalError::CANNOT_CANCEL->message(), RentalError::CANNOT_CANCEL->value);
