<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\CreateRentalDTO;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Application\UseCases\CreateRentalUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\ExistsCarRole;
use App\Core\Rental\Domain\Roles\ExistsClientRole;
use App\Core\Rental\Domain\Roles\NoOverlappingRentalRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Errors\SharedError;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use Tests\Fixtures\Transaction\TransactionManagerSpy;

const TEST_CREATED_RENTAL_UUID = '44444444-4444-4444-8444-444444444444';
const TEST_RENTAL_CAR_UUID = '55555555-5555-4555-8555-555555555555';
const TEST_RENTAL_CLIENT_UUID = '66666666-6666-4666-8666-666666666666';

beforeEach(function () {
    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->repository->shouldReceive('existsOverlapping')->andReturn(false)->byDefault();
    $this->uuidGenerator = Mockery::mock(UuidGeneratorInterface::class);
    $this->uuidGenerator->shouldReceive('generate')
        ->andReturn(Uuid::fromString(TEST_CREATED_RENTAL_UUID));

    $this->carQuery = Mockery::mock(CarAvailabilityQueryInterface::class);
    $this->carQuery->shouldReceive('exists')->with(sameUuid(TEST_RENTAL_CAR_UUID))->andReturn(true)->byDefault();
    $this->clientQuery = Mockery::mock(ClientExistsQueryInterface::class);
    $this->clientQuery->shouldReceive('exists')->with(sameUuid(TEST_RENTAL_CLIENT_UUID))->andReturn(true)->byDefault();

    $this->carLock = Mockery::mock(CarLockInterface::class);
    $this->carLock->shouldReceive('lock')->byDefault();
    $this->transaction = new TransactionManagerSpy();

    $this->useCase = new CreateRentalUseCase(
        $this->repository,
        $this->uuidGenerator,
        new ExistsClientRole($this->clientQuery),
        new ExistsCarRole($this->carQuery),
        new NoOverlappingRentalRole($this->repository),
        $this->carLock,
        $this->transaction,
    );
});

/**
 * @param  array<string, int|string>  $overrides
 */
function createRentalDTO(array $overrides = []): CreateRentalDTO
{
    $fields = array_merge([
        'car_uuid' => TEST_RENTAL_CAR_UUID,
        'client_uuid' => TEST_RENTAL_CLIENT_UUID,
        'day_price_cents' => 5000,
        'start_date' => '2026-03-09 10:00:00',
        'end_date' => '2026-03-19 10:00:00',
    ], $overrides);

    return new CreateRentalDTO(
        carUuid: $fields['car_uuid'],
        clientUuid: $fields['client_uuid'],
        dayPriceCents: $fields['day_price_cents'],
        startDate: $fields['start_date'],
        endDate: $fields['end_date'],
    );
}

it('creates a reservation with a generated uuid and the dto data', function () {
    $this->repository->shouldReceive('save')
        ->once()
        ->with(Mockery::on(static fn (Rental $rental): bool => $rental->uuid->value === TEST_CREATED_RENTAL_UUID
            && $rental->carUuid->value === TEST_RENTAL_CAR_UUID
            && $rental->clientUuid->value === TEST_RENTAL_CLIENT_UUID
            && $rental->dayPrice->equals(Money::fromCents(5000))
            && $rental->period->startDate() === '2026-03-09 10:00:00'
            && $rental->period->endDate() === '2026-03-19 10:00:00'
            && $rental->status === RentalStatus::RESERVED
            && $rental->pickUp === null
            && $rental->dropOff === null))
        ->andReturnUsing(static fn (Rental $rental): Rental => $rental);

    $result = $this->useCase->execute(createRentalDTO());

    expect($result->uuid->value)->toBe(TEST_CREATED_RENTAL_UUID)
        ->and($result->totalPrice()->cents)->toBe(50000);
});

it('returns the rental persisted by the repository', function () {
    $persistedRental = Rental::restore(
        TEST_RENTAL_CAR_UUID,
        TEST_RENTAL_CLIENT_UUID,
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-19 10:00:00'),
        RentalStatus::RESERVED,
        null,
        null,
        TEST_CREATED_RENTAL_UUID,
    );

    $this->repository->shouldReceive('save')->once()->andReturn($persistedRental);

    expect($this->useCase->execute(createRentalDTO()))->toBe($persistedRental);
});

it('does not save the rental when the domain rejects it', function () {
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createRentalDTO([
        'start_date' => '2026-03-19 10:00:00',
        'end_date' => '2026-03-09 10:00:00',
    ]));
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_DATE_INTERVAL->message(),
);

it('does not save the rental when the day price is negative', function () {
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createRentalDTO(['day_price_cents' => -1]));
})->throws(
    SharedDomainException::class,
    SharedError::NEGATIVE_MONEY->message(),
);

it('does not save the rental when the client does not exist', function () {
    $this->clientQuery->shouldReceive('exists')->with(sameUuid(TEST_RENTAL_CLIENT_UUID))->andReturn(false);
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createRentalDTO());
})->throws(
    RentalDomainException::class,
    RentalError::CLIENT_NOT_FOUND->message(),
    RentalError::CLIENT_NOT_FOUND->value,
);

it('does not save the rental when the car does not exist', function () {
    $this->carQuery->shouldReceive('exists')->with(sameUuid(TEST_RENTAL_CAR_UUID))->andReturn(false);
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createRentalDTO());
})->throws(
    RentalDomainException::class,
    RentalError::CAR_NOT_FOUND->message(),
    RentalError::CAR_NOT_FOUND->value,
);

it('locks the car before checking its schedule and saves inside the same transaction', function () {
    $timeline = [];
    $recordStep = function (string $step) use (&$timeline): Closure {
        return function () use (&$timeline, $step): void {
            $timeline[] = [$step, $this->transaction->isRunning()];
        };
    };
    $this->carLock->shouldReceive('lock')->once()->with(sameUuid(TEST_RENTAL_CAR_UUID))->andReturnUsing($recordStep('lock'));
    $this->repository->shouldReceive('existsOverlapping')->once()->andReturnUsing(static function () use ($recordStep): bool {
        $recordStep('existsOverlapping')();

        return false;
    });
    $this->repository->shouldReceive('save')->once()->andReturnUsing(static function (Rental $rental) use ($recordStep): Rental {
        $recordStep('save')();

        return $rental;
    });

    $this->useCase->execute(createRentalDTO());

    expect($timeline)->toBe([['lock', true], ['existsOverlapping', true], ['save', true]]);
});

it('reserves a car that is not in the yard now', function () {
    $this->carQuery->shouldNotReceive('isAvailable');
    $this->repository->shouldReceive('save')->once()->andReturnArg(0);

    $result = $this->useCase->execute(createRentalDTO());

    expect($result->status)->toBe(RentalStatus::RESERVED);
});

it('does not query car and client when the rental data is invalid', function () {
    $this->carLock->shouldNotReceive('lock');
    $this->clientQuery->shouldNotReceive('exists');
    $this->carQuery->shouldNotReceive('exists');
    $this->repository->shouldNotReceive('existsOverlapping');

    $this->useCase->execute(createRentalDTO(['end_date' => '2026-03-01 10:00:00']));
})->throws(RentalDomainException::class, RentalError::INVALID_DATE_INTERVAL->message());

it('does not save the rental when the car is already rented in the period', function () {
    $this->repository->shouldReceive('existsOverlapping')
        ->with(sameUuid(TEST_RENTAL_CAR_UUID), Mockery::type(RentalPeriod::class), null)
        ->andReturn(true);
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createRentalDTO());
})->throws(
    RentalDomainException::class,
    RentalError::CAR_ALREADY_RENTED_IN_PERIOD->message(),
    RentalError::CAR_ALREADY_RENTED_IN_PERIOD->value,
);

it('does not check overlapping rentals of a car that does not exist', function () {
    $this->carQuery->shouldReceive('exists')->with(sameUuid(TEST_RENTAL_CAR_UUID))->andReturn(false);
    $this->repository->shouldNotReceive('existsOverlapping');

    $this->useCase->execute(createRentalDTO());
})->throws(RentalDomainException::class, RentalError::CAR_NOT_FOUND->message());
