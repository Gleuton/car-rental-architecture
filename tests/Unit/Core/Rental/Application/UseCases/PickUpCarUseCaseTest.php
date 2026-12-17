<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Application\UseCases\PickUpCarUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Events\CarPickedUp;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Rental\Domain\Queries\CarMileageQueryInterface;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\CarIsAvailableRole;
use App\Core\Rental\Domain\Roles\ClientHasValidDriverLicenseRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;
use App\Core\Shared\Domain\ValueObjects\Money;
use Tests\Fixtures\Transaction\TransactionManagerSpy;

const PICK_UP_RENTAL_UUID = '11111111-1111-4111-8111-111111111111';
const PICK_UP_CAR_UUID = '22222222-2222-4222-8222-222222222222';
const PICK_UP_CLIENT_UUID = '33333333-3333-4333-8333-333333333333';

function rentalToPickUp(RentalStatus $status = RentalStatus::RESERVED): Rental
{
    return Rental::restore(
        PICK_UP_CAR_UUID,
        PICK_UP_CLIENT_UUID,
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2030-05-10 10:00:00', '2030-05-12 10:00:00'),
        $status,
        null,
        null,
        PICK_UP_RENTAL_UUID,
    );
}

beforeEach(function () {
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->repository->shouldReceive('findByUuid')->with(PICK_UP_RENTAL_UUID)->andReturn(rentalToPickUp())->byDefault();
    $this->carMileage = Mockery::mock(CarMileageQueryInterface::class);
    $this->carMileage->shouldReceive('currentKm')->with(sameUuid(PICK_UP_CAR_UUID))->andReturn(15000)->byDefault();
    $this->carAvailability = Mockery::mock(CarAvailabilityQueryInterface::class);
    $this->carAvailability->shouldReceive('isAvailable')->with(sameUuid(PICK_UP_CAR_UUID))->andReturn(true)->byDefault();
    $this->clientDriverLicense = Mockery::mock(ClientDriverLicenseQueryInterface::class);
    $this->clientDriverLicense->shouldReceive('driverLicenseExpirationOf')->with(sameUuid(PICK_UP_CLIENT_UUID))->andReturn('2031-01-01')->byDefault();
    $this->clock = Mockery::mock(ClockInterface::class);
    $this->clock->shouldReceive('now')->andReturn(new DateTimeImmutable('2030-05-10 10:15:00 UTC'));
    $this->events = Mockery::mock(DomainEventDispatcherInterface::class);
    $this->carLock = Mockery::mock(CarLockInterface::class);
    $this->carLock->shouldReceive('lockCarOfRental')->byDefault();
    $this->transaction = new TransactionManagerSpy();

    $this->useCase = new PickUpCarUseCase(
        $this->repository,
        $this->carMileage,
        new CarIsAvailableRole($this->carAvailability),
        new ClientHasValidDriverLicenseRole($this->clientDriverLicense),
        $this->clock,
        $this->events,
        $this->carLock,
        $this->transaction,
    );
});

it('activates the rental with the current car km and moment and announces the pick-up', function () {
    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Rental $rental): bool => $rental->uuid->value === PICK_UP_RENTAL_UUID
            && $rental->status === RentalStatus::ACTIVE
            && $rental->pickUp?->km === 15000
            && $rental->pickUp->moment() === '2030-05-10 10:15:00'))
        ->andReturnArg(0)
        ->globally()->ordered();
    $this->events->shouldReceive('dispatch')
        ->once()
        ->with(Mockery::on(static fn (CarPickedUp $event): bool => $event->carUuid === PICK_UP_CAR_UUID))
        ->globally()->ordered();

    $result = $this->useCase->execute(RentalUuidDTO::fromUuid(PICK_UP_RENTAL_UUID));

    expect($result->status)->toBe(RentalStatus::ACTIVE);
});

it('locks the car of the rental before reading it, and checks the car, saves and announces inside the same transaction', function () {
    $timeline = [];
    $recordStep = function (string $step) use (&$timeline): void {
        $timeline[] = [$step, $this->transaction->isRunning()];
    };
    $this->carLock->shouldReceive('lockCarOfRental')
        ->once()
        ->with(sameUuid(PICK_UP_RENTAL_UUID))
        ->andReturnUsing(static fn () => $recordStep('lockCarOfRental'));
    $this->repository->shouldReceive('findByUuid')->once()->andReturnUsing(static function () use ($recordStep): Rental {
        $recordStep('findByUuid');

        return rentalToPickUp();
    });
    $this->carAvailability->shouldReceive('isAvailable')->once()->andReturnUsing(static function () use ($recordStep): bool {
        $recordStep('isAvailable');

        return true;
    });
    $this->repository->shouldReceive('update')->once()->andReturnUsing(static function (Rental $rental) use ($recordStep): Rental {
        $recordStep('update');

        return $rental;
    });
    $this->events->shouldReceive('dispatch')->once()->andReturnUsing(static fn () => $recordStep('dispatch'));

    $this->useCase->execute(RentalUuidDTO::fromUuid(PICK_UP_RENTAL_UUID));

    expect($timeline)->toBe([
        ['lockCarOfRental', true],
        ['findByUuid', true],
        ['isAvailable', true],
        ['update', true],
        ['dispatch', true],
    ]);
});

it('answers not found for a malformed rental uuid without locking or reading anything', function () {
    $this->carLock->shouldNotReceive('lockCarOfRental');
    $this->repository->shouldReceive('findByUuid')->never()->andReturn(rentalToPickUp());

    $this->useCase->execute(RentalUuidDTO::fromUuid('not-a-uuid'));
})->throws(RentalNotFoundException::class);

it('does not pick up a rental that breaks a rule', function (Closure $breakRule, RentalError $expectedError) {
    $breakRule($this);
    $this->repository->shouldNotReceive('update');
    $this->events->shouldNotReceive('dispatch');

    expect(fn () => $this->useCase->execute(RentalUuidDTO::fromUuid(PICK_UP_RENTAL_UUID)))
        ->toThrow(RentalDomainException::class, $expectedError->message());
})->with([
    'rental is not reserved' => [
        fn ($test) => $test->repository->shouldReceive('findByUuid')->andReturn(rentalToPickUp(RentalStatus::ACTIVE)),
        RentalError::CANNOT_PICK_UP,
    ],
    'car is not in the yard' => [
        fn ($test) => $test->carAvailability->shouldReceive('isAvailable')->andReturn(false),
        RentalError::CAR_UNAVAILABLE,
    ],
    'driver license is expired' => [
        fn ($test) => $test->clientDriverLicense->shouldReceive('driverLicenseExpirationOf')->andReturn('2030-05-09'),
        RentalError::DRIVER_LICENSE_EXPIRED,
    ],
]);

it('reports the status error before checking the car and the driver license', function () {
    $this->repository->shouldReceive('findByUuid')->andReturn(rentalToPickUp(RentalStatus::CANCELED));
    $this->carAvailability->shouldNotReceive('isAvailable');
    $this->clientDriverLicense->shouldNotReceive('driverLicenseExpirationOf');

    $this->useCase->execute(RentalUuidDTO::fromUuid(PICK_UP_RENTAL_UUID));
})->throws(RentalDomainException::class, RentalError::CANNOT_PICK_UP->message());
