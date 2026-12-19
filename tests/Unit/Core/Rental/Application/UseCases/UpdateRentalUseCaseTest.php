<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\UpdateRentalDTO;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Application\UseCases\UpdateRentalUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\ExistsCarRole;
use App\Core\Rental\Domain\Roles\ExistsClientRole;
use App\Core\Rental\Domain\Roles\NoOverlappingRentalRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Money;
use Tests\Fixtures\Transaction\TransactionManagerSpy;

const TEST_UPDATED_RENTAL_UUID = '77777777-7777-4777-8777-777777777777';
const TEST_CURRENT_CAR_UUID = '55555555-5555-4555-8555-555555555555';
const TEST_CURRENT_CLIENT_UUID = '66666666-6666-4666-8666-666666666666';
const TEST_OTHER_CAR_UUID = '88888888-8888-4888-8888-888888888888';
const TEST_OTHER_CLIENT_UUID = '99999999-9999-4999-8999-999999999999';

beforeEach(function () {
    $this->existingRental = Rental::restore(
        TEST_CURRENT_CAR_UUID,
        TEST_CURRENT_CLIENT_UUID,
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2026-03-01 08:00:00', '2026-03-05 08:00:00'),
        RentalStatus::RESERVED,
        null,
        null,
        TEST_UPDATED_RENTAL_UUID,
    );

    $this->repository = Mockery::mock(RentalRepositoryInterface::class);
    $this->repository->shouldReceive('findByUuid')
        ->with(TEST_UPDATED_RENTAL_UUID)
        ->andReturn($this->existingRental)
        ->byDefault();
    $this->repository->shouldReceive('existsOverlapping')->andReturn(false)->byDefault();
    $this->repository->shouldReceive('update')
        ->andReturnUsing(static fn (Rental $rental): Rental => $rental)
        ->byDefault();

    $this->carQuery = Mockery::mock(CarAvailabilityQueryInterface::class);
    $this->carQuery->shouldReceive('exists')->andReturn(true)->byDefault();
    $this->clientQuery = Mockery::mock(ClientExistsQueryInterface::class);
    $this->clientQuery->shouldReceive('exists')->andReturn(true)->byDefault();

    $this->carLock = Mockery::mock(CarLockInterface::class);
    $this->carLock->shouldReceive('lockCarOfRental')->byDefault();
    $this->transaction = new TransactionManagerSpy();

    $this->useCase = new UpdateRentalUseCase(
        $this->repository,
        new ExistsClientRole($this->clientQuery),
        new ExistsCarRole($this->carQuery),
        new NoOverlappingRentalRole($this->repository),
        $this->carLock,
        $this->transaction,
    );
});

/**
 * @param  array<string, int|string>  $changedFields
 */
function updateRentalDTO(array $changedFields): UpdateRentalDTO
{
    return new UpdateRentalDTO(
        uuid: TEST_UPDATED_RENTAL_UUID,
        carUuid: $changedFields['car_uuid'] ?? null,
        clientUuid: $changedFields['client_uuid'] ?? null,
        dayPriceCents: $changedFields['day_price_cents'] ?? null,
        startDate: $changedFields['start_date'] ?? null,
        endDate: $changedFields['end_date'] ?? null,
    );
}

it('updates a rental successfully', function () {
    $this->repository->shouldReceive('update')
        ->once()
        ->andReturnUsing(static fn (Rental $rental): Rental => $rental);

    $result = $this->useCase->execute(updateRentalDTO([
        'day_price_cents' => 7000,
        'start_date' => '2026-03-10 08:00:00',
        'end_date' => '2026-03-12 08:00:00',
    ]));

    expect($result->dayPrice->cents)->toBe(7000)
        ->and($result->period->startDate())->toBe('2026-03-10 08:00:00')
        ->and($result->period->endDate())->toBe('2026-03-12 08:00:00')
        ->and($result->totalPrice()->cents)->toBe(14000)
        ->and($result->status)->toBe(RentalStatus::RESERVED)
        ->and($result->carUuid->value)->toBe(TEST_CURRENT_CAR_UUID)
        ->and($result->clientUuid->value)->toBe(TEST_CURRENT_CLIENT_UUID)
        ->and($result->uuid->value)->toBe(TEST_UPDATED_RENTAL_UUID);
});

it('locks the car of the rental before reading it, and checks the schedule and saves inside the same transaction', function () {
    $timeline = [];
    $recordStep = function (string $step) use (&$timeline): void {
        $timeline[] = [$step, $this->transaction->isRunning()];
    };
    $this->carLock->shouldReceive('lockCarOfRental')
        ->once()
        ->with(sameUuid(TEST_UPDATED_RENTAL_UUID))
        ->andReturnUsing(static fn () => $recordStep('lockCarOfRental'));
    $this->repository->shouldReceive('findByUuid')->once()->andReturnUsing(function () use ($recordStep): Rental {
        $recordStep('findByUuid');

        return $this->existingRental;
    });
    $this->repository->shouldReceive('existsOverlapping')->once()->andReturnUsing(static function () use ($recordStep): bool {
        $recordStep('existsOverlapping');

        return false;
    });
    $this->repository->shouldReceive('update')->once()->andReturnUsing(static function (Rental $rental) use ($recordStep): Rental {
        $recordStep('update');

        return $rental;
    });

    $this->useCase->execute(updateRentalDTO(['end_date' => '2026-03-06 08:00:00']));

    expect($timeline)->toBe([
        ['lockCarOfRental', true],
        ['findByUuid', true],
        ['existsOverlapping', true],
        ['update', true],
    ]);
});

it('answers not found for a malformed rental uuid without locking or reading anything', function () {
    $this->carLock->shouldNotReceive('lockCarOfRental');
    $this->repository->shouldReceive('findByUuid')->never()->andReturn($this->existingRental);

    $this->useCase->execute(new UpdateRentalDTO('not-a-uuid', null, null, null, null, null));
})->throws(RentalNotFoundException::class);

it('locks the new car together with the car of the rental when the car changes', function () {
    $this->carLock->shouldReceive('lockCarOfRental')
        ->once()
        ->with(sameUuid(TEST_UPDATED_RENTAL_UUID), sameUuid(TEST_OTHER_CAR_UUID));

    $result = $this->useCase->execute(updateRentalDTO(['car_uuid' => TEST_OTHER_CAR_UUID]));

    expect($result->carUuid->value)->toBe(TEST_OTHER_CAR_UUID);
});

it('keeps the current values of absent fields and recalculates the total', function (
    array $changedFields,
    int $expectedDayPriceCents,
    string $expectedStartDate,
    string $expectedEndDate,
    int $expectedTotalCents,
) {
    $result = $this->useCase->execute(updateRentalDTO($changedFields));

    expect($result->dayPrice->cents)->toBe($expectedDayPriceCents)
        ->and($result->period->startDate())->toBe($expectedStartDate)
        ->and($result->period->endDate())->toBe($expectedEndDate)
        ->and($result->totalPrice()->cents)->toBe($expectedTotalCents);
})->with([
    'only day price' => [['day_price_cents' => 7000], 7000, '2026-03-01 08:00:00', '2026-03-05 08:00:00', 28000],
    'only start date' => [['start_date' => '2026-03-03 08:00:00'], 5000, '2026-03-03 08:00:00', '2026-03-05 08:00:00', 10000],
    'only end date' => [['end_date' => '2026-03-02 09:00:00'], 5000, '2026-03-01 08:00:00', '2026-03-02 09:00:00', 10000],
    'nothing' => [[], 5000, '2026-03-01 08:00:00', '2026-03-05 08:00:00', 20000],
]);

it('does not update a rental that is no longer reserved', function (RentalStatus $status) {
    $this->repository->shouldReceive('findByUuid')->andReturn(Rental::restore(
        TEST_CURRENT_CAR_UUID,
        TEST_CURRENT_CLIENT_UUID,
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2026-03-01 08:00:00', '2026-03-05 08:00:00'),
        $status,
        null,
        null,
        TEST_UPDATED_RENTAL_UUID,
    ));
    $this->clientQuery->shouldNotReceive('exists');
    $this->carQuery->shouldNotReceive('exists');
    $this->repository->shouldNotReceive('existsOverlapping');
    $this->repository->shouldNotReceive('update');

    $this->useCase->execute(updateRentalDTO(['client_uuid' => TEST_OTHER_CLIENT_UUID, 'car_uuid' => TEST_OTHER_CAR_UUID]));
})->with([
    'active' => RentalStatus::ACTIVE,
    'returned' => RentalStatus::RETURNED,
    'canceled' => RentalStatus::CANCELED,
])->throws(RentalDomainException::class, RentalError::CANNOT_EDIT->message(), RentalError::CANNOT_EDIT->value);

it('propagates exception when rental is not found during update', function () {
    $this->repository->shouldReceive('findByUuid')
        ->with(TEST_UPDATED_RENTAL_UUID)
        ->once()
        ->andThrow(new RentalNotFoundException());
    $this->repository->shouldNotReceive('update');

    $this->useCase->execute(updateRentalDTO(['day_price_cents' => 7000]));
})->throws(RentalNotFoundException::class);

it('does not validate business rules for fields that did not change', function (array $changedFields) {
    $this->clientQuery->shouldNotReceive('exists');
    $this->carQuery->shouldNotReceive('exists');
    $this->repository->shouldNotReceive('existsOverlapping');
    $this->repository->shouldReceive('update')
        ->once()
        ->andReturnUsing(static fn (Rental $rental): Rental => $rental);

    $this->useCase->execute(updateRentalDTO($changedFields));
})->with([
    'nothing' => [[]],
    'only day price' => [['day_price_cents' => 7000]],
    'same client' => [['client_uuid' => TEST_CURRENT_CLIENT_UUID]],
    'same car' => [['car_uuid' => TEST_CURRENT_CAR_UUID]],
    'same period' => [['start_date' => '2026-03-01 08:00:00', 'end_date' => '2026-03-05 08:00:00']],
]);

it('accepts a new client that exists without checking the car', function () {
    $this->clientQuery->shouldReceive('exists')->with(sameUuid(TEST_OTHER_CLIENT_UUID))->once()->andReturn(true);
    $this->carQuery->shouldNotReceive('exists');
    $this->repository->shouldNotReceive('existsOverlapping');

    $result = $this->useCase->execute(updateRentalDTO(['client_uuid' => TEST_OTHER_CLIENT_UUID]));

    expect($result->clientUuid->value)->toBe(TEST_OTHER_CLIENT_UUID);
});

it('checks the new car and its schedule ignoring the rental itself, without requiring it in the yard', function () {
    $this->carQuery->shouldReceive('exists')->with(sameUuid(TEST_OTHER_CAR_UUID))->once()->andReturn(true);
    $this->carQuery->shouldNotReceive('isAvailable');
    $this->repository->shouldReceive('existsOverlapping')
        ->with(sameUuid(TEST_OTHER_CAR_UUID), Mockery::type(RentalPeriod::class), sameUuid(TEST_UPDATED_RENTAL_UUID))
        ->once()
        ->andReturn(false);
    $this->clientQuery->shouldNotReceive('exists');

    $result = $this->useCase->execute(updateRentalDTO(['car_uuid' => TEST_OTHER_CAR_UUID]));

    expect($result->carUuid->value)->toBe(TEST_OTHER_CAR_UUID);
});

it('checks the schedule of the current car ignoring the rental itself when the period changes', function () {
    $this->repository->shouldReceive('existsOverlapping')
        ->with(
            sameUuid(TEST_CURRENT_CAR_UUID),
            Mockery::on(static fn (RentalPeriod $window): bool => $window->startDate() === '2026-03-10 06:00:00'
                && $window->endDate() === '2026-03-12 10:00:00'),
            sameUuid(TEST_UPDATED_RENTAL_UUID),
        )
        ->once()
        ->andReturn(false);
    $this->carQuery->shouldNotReceive('exists');

    $this->useCase->execute(updateRentalDTO([
        'start_date' => '2026-03-10 08:00:00',
        'end_date' => '2026-03-12 08:00:00',
    ]));
});

it('does not update a rental that breaks a business rule', function (
    Closure $breakRule,
    array $changedFields,
    RentalError $expectedError,
) {
    $breakRule($this);
    $this->repository->shouldNotReceive('update');

    expect(fn () => $this->useCase->execute(updateRentalDTO($changedFields)))
        ->toThrow(RentalDomainException::class, $expectedError->message());
})->with([
    'new client does not exist' => [
        fn ($test) => $test->clientQuery->shouldReceive('exists')->with(sameUuid(TEST_OTHER_CLIENT_UUID))->andReturn(false),
        ['client_uuid' => TEST_OTHER_CLIENT_UUID],
        RentalError::CLIENT_NOT_FOUND,
    ],
    'new car does not exist' => [
        fn ($test) => $test->carQuery->shouldReceive('exists')->with(sameUuid(TEST_OTHER_CAR_UUID))->andReturn(false),
        ['car_uuid' => TEST_OTHER_CAR_UUID],
        RentalError::CAR_NOT_FOUND,
    ],
    'new car is already rented in the period' => [
        fn ($test) => $test->repository->shouldReceive('existsOverlapping')->andReturn(true),
        ['car_uuid' => TEST_OTHER_CAR_UUID],
        RentalError::CAR_ALREADY_RENTED_IN_PERIOD,
    ],
    'new period conflicts with another rental' => [
        fn ($test) => $test->repository->shouldReceive('existsOverlapping')->andReturn(true),
        ['end_date' => '2026-03-06 08:00:00'],
        RentalError::CAR_ALREADY_RENTED_IN_PERIOD,
    ],
]);
