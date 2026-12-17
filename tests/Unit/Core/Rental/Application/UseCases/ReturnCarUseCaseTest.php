<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\ReturnCarDTO;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Application\UseCases\ReturnCarUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Events\CarReturned;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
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
    $this->carLock = Mockery::mock(CarLockInterface::class);
    $this->carLock->shouldReceive('lockCarOfRental')->byDefault();
    $this->transaction = new TransactionManagerSpy();

    $this->useCase = new ReturnCarUseCase($this->repository, $this->clock, $this->events, $this->carLock, $this->transaction);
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

it('locks the car of the rental before reading it, and saves and announces inside the same transaction', function () {
    $timeline = [];
    $recordStep = function (string $step) use (&$timeline): void {
        $timeline[] = [$step, $this->transaction->isRunning()];
    };
    $this->carLock->shouldReceive('lockCarOfRental')
        ->once()
        ->with(sameUuid(RETURN_RENTAL_UUID))
        ->andReturnUsing(static fn () => $recordStep('lockCarOfRental'));
    $this->repository->shouldReceive('findByUuid')->once()->andReturnUsing(static function () use ($recordStep): Rental {
        $recordStep('findByUuid');

        return rentalToReturn();
    });
    $this->repository->shouldReceive('update')->once()->andReturnUsing(static function (Rental $rental) use ($recordStep): Rental {
        $recordStep('update');

        return $rental;
    });
    $this->events->shouldReceive('dispatch')->once()->andReturnUsing(static fn () => $recordStep('dispatch'));

    $this->useCase->execute(new ReturnCarDTO(RETURN_RENTAL_UUID, 15350));

    expect($timeline)->toBe([
        ['lockCarOfRental', true],
        ['findByUuid', true],
        ['update', true],
        ['dispatch', true],
    ]);
});

it('answers not found for a malformed rental uuid without locking or reading anything', function () {
    $this->carLock->shouldNotReceive('lockCarOfRental');
    $this->repository->shouldReceive('findByUuid')->never()->andReturn(rentalToReturn());

    $this->useCase->execute(new ReturnCarDTO('not-a-uuid', 15350));
})->throws(RentalNotFoundException::class);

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
