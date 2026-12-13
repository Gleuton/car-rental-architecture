<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Application\UseCases\DeleteRentalUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\PickUp;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Money;

const DELETE_RENTAL_UUID = '11111111-1111-4111-8111-111111111111';

function rentalToDelete(RentalStatus $status): Rental
{
    return Rental::restore(
        '22222222-2222-4222-8222-222222222222',
        '33333333-3333-4333-8333-333333333333',
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2030-05-10 10:00:00', '2030-05-12 10:00:00'),
        $status,
        $status === RentalStatus::ACTIVE ? PickUp::at(1000, new DateTimeImmutable('2030-05-10 10:00:00 UTC')) : null,
        null,
        DELETE_RENTAL_UUID,
    );
}

beforeEach(function () {
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->useCase = new DeleteRentalUseCase($this->repository);
});

it('deletes a rental that is not active', function (RentalStatus $status) {
    $this->repository->shouldReceive('findByUuid')->with(DELETE_RENTAL_UUID)->andReturn(rentalToDelete($status));
    $this->repository->shouldReceive('deleteByUuid')->with(DELETE_RENTAL_UUID)->once();

    $this->useCase->execute(RentalUuidDTO::fromUuid(DELETE_RENTAL_UUID));
})->with([
    'reserved' => RentalStatus::RESERVED,
    'returned' => RentalStatus::RETURNED,
    'canceled' => RentalStatus::CANCELED,
]);

it('does not delete an active rental', function () {
    $this->repository->shouldReceive('findByUuid')->andReturn(rentalToDelete(RentalStatus::ACTIVE));
    $this->repository->shouldNotReceive('deleteByUuid');

    $this->useCase->execute(RentalUuidDTO::fromUuid(DELETE_RENTAL_UUID));
})->throws(
    RentalDomainException::class,
    RentalError::CANNOT_DELETE_ACTIVE->message(),
    RentalError::CANNOT_DELETE_ACTIVE->value,
);

it('propagates the error when the rental is not found', function () {
    $this->repository->shouldReceive('findByUuid')->andThrow(new RentalNotFoundException());
    $this->repository->shouldNotReceive('deleteByUuid');

    $this->useCase->execute(RentalUuidDTO::fromUuid(DELETE_RENTAL_UUID));
})->throws(RentalNotFoundException::class);
