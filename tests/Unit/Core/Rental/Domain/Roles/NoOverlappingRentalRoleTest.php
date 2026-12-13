<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\NoOverlappingRentalRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Uuid;

beforeEach(function () {
    $this->carUuid = '11111111-1111-4111-8111-111111111111';
    $this->rentalUuid = '33333333-3333-4333-8333-333333333333';
    $this->period = RentalPeriod::fromStrings('2026-03-10 10:00:00', '2026-03-10 12:00:00');
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->role = new NoOverlappingRentalRole($this->repository);
});

function isWindowWithPreparationInterval(): Closure
{
    return static fn (RentalPeriod $window): bool => $window->startDate() === '2026-03-10 08:00:00'
        && $window->endDate() === '2026-03-10 14:00:00';
}

it('accepts a period with no rental of the car within two hours', function () {
    $this->repository->shouldReceive('existsOverlapping')
        ->with(sameUuid($this->carUuid), Mockery::on(isWindowWithPreparationInterval()), null)
        ->once()
        ->andReturn(false);

    $this->role->validate(Uuid::fromString($this->carUuid), $this->period);

    expect(true)->toBeTrue();
});

it('rejects a period with a rental of the car within two hours', function () {
    $this->repository->shouldReceive('existsOverlapping')
        ->with(sameUuid($this->carUuid), Mockery::on(isWindowWithPreparationInterval()), null)
        ->once()
        ->andReturn(true);

    $this->role->validate(Uuid::fromString($this->carUuid), $this->period);
})->throws(
    RentalDomainException::class,
    RentalError::CAR_ALREADY_RENTED_IN_PERIOD->message(),
    RentalError::CAR_ALREADY_RENTED_IN_PERIOD->value,
);

it('passes the rental to ignore to the repository', function () {
    $this->repository->shouldReceive('existsOverlapping')
        ->with(sameUuid($this->carUuid), Mockery::on(isWindowWithPreparationInterval()), sameUuid($this->rentalUuid))
        ->once()
        ->andReturn(false);

    $this->role->validate(Uuid::fromString($this->carUuid), $this->period, Uuid::fromString($this->rentalUuid));

    expect(true)->toBeTrue();
});
