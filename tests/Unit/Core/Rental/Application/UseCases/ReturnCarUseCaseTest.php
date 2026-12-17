<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\ReturnCarDTO;
use App\Core\Rental\Application\UseCases\ReturnCarUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Events\CarReturned;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\PickUp;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;
use App\Core\Shared\Domain\ValueObjects\Money;
use Tests\Fixtures\Transaction\TransactionManagerSpy;

const RETURN_RENTAL_UUID = '11111111-1111-4111-8111-111111111111';
const RETURN_CAR_UUID = '22222222-2222-4222-8222-222222222222';

function rentalToReturn(RentalStatus $status = RentalStatus::ACTIVE): Rental
{
    return Rental::restore(
        RETURN_CAR_UUID,
        '33333333-3333-4333-8333-333333333333',
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2030-05-10 10:00:00', '2030-05-12 10:00:00'),
        $status,
        $status === RentalStatus::ACTIVE ? PickUp::at(15000, new DateTimeImmutable('2030-05-10 10:15:00 UTC')) : null,
        null,
        RETURN_RENTAL_UUID,
    );
}

beforeEach(function () {
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->repository->shouldReceive('findByUuid')->with(RETURN_RENTAL_UUID)->andReturn(rentalToReturn())->byDefault();
    $this->clock = Mockery::mock(ClockInterface::class);
    $this->clock->shouldReceive('now')->andReturn(new DateTimeImmutable('2030-05-13 09:00:00 UTC'));
    $this->events = Mockery::mock(DomainEventDispatcherInterface::class);
    $this->transaction = new TransactionManagerSpy();

    $this->useCase = new ReturnCarUseCase($this->repository, $this->clock, $this->events, $this->transaction);
});

it('returns the car with the final km and moment and announces the return', function () {
    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Rental $rental): bool => $rental->uuid->value === RETURN_RENTAL_UUID
            && $rental->status === RentalStatus::RETURNED
            && $rental->dropOff?->km === 15350
            && $rental->dropOff->moment() === '2030-05-13 09:00:00'))
        ->andReturnArg(0)
        ->globally()->ordered();
    $this->events->shouldReceive('dispatch')
        ->once()
        ->with(Mockery::on(static fn (CarReturned $event): bool => $event->carUuid === RETURN_CAR_UUID
            && $event->finalKm === 15350))
        ->globally()->ordered();

    $result = $this->useCase->execute(new ReturnCarDTO(RETURN_RENTAL_UUID, 15350));

    expect($result->totalPrice()->cents)->toBe(15000);
});

it('saves the rental and announces the return inside one transaction', function () {
    $writesInsideTransaction = [];
    $this->repository->shouldReceive('update')
        ->once()
        ->andReturnUsing(function (Rental $rental) use (&$writesInsideTransaction): Rental {
            $writesInsideTransaction['update'] = $this->transaction->isRunning();

            return $rental;
        });
    $this->events->shouldReceive('dispatch')
        ->once()
        ->andReturnUsing(function () use (&$writesInsideTransaction): void {
            $writesInsideTransaction['dispatch'] = $this->transaction->isRunning();
        });

    $this->useCase->execute(new ReturnCarDTO(RETURN_RENTAL_UUID, 15350));

    expect($writesInsideTransaction)->toBe(['update' => true, 'dispatch' => true]);
});

it('does not return a rental that breaks a rule', function (Closure $breakRule, int $finalKm, RentalError $expectedError) {
    $breakRule($this);
    $this->repository->shouldNotReceive('update');
    $this->events->shouldNotReceive('dispatch');

    expect(fn () => $this->useCase->execute(new ReturnCarDTO(RETURN_RENTAL_UUID, $finalKm)))
        ->toThrow(RentalDomainException::class, $expectedError->message());
})->with([
    'rental is not active' => [
        fn ($test) => $test->repository->shouldReceive('findByUuid')->andReturn(rentalToReturn(RentalStatus::RESERVED)),
        15350,
        RentalError::CANNOT_RETURN,
    ],
    'final km below the initial km' => [fn () => null, 14999, RentalError::FINAL_KM_LESS_THAN_INITIAL],
    'negative final km' => [fn () => null, -1, RentalError::INVALID_FINAL_KM],
]);
