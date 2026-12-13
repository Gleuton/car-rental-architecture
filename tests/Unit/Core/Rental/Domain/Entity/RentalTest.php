<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\DropOff;
use App\Core\Rental\Domain\ValueObjects\PickUp;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Errors\SharedError;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;

const TEST_RENTAL_UUID = '33333333-3333-4333-8333-333333333333';
const TEST_RENTAL_ENTITY_CAR_UUID = '44444444-4444-4444-8444-444444444444';
const TEST_RENTAL_ENTITY_CLIENT_UUID = '55555555-5555-4555-8555-555555555555';

function reservedRental(string $endDate = '2026-03-19 10:00:00'): Rental
{
    return Rental::new(
        uuid: Uuid::fromString(TEST_RENTAL_UUID),
        carUuid: Uuid::fromString(TEST_RENTAL_ENTITY_CAR_UUID),
        clientUuid: Uuid::fromString(TEST_RENTAL_ENTITY_CLIENT_UUID),
        dayPrice: Money::fromCents(5000),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', $endDate),
    );
}

function restoredRental(RentalStatus $status, ?PickUp $pickUp = null, ?DropOff $dropOff = null): Rental
{
    return Rental::restore(
        carUuid: TEST_RENTAL_ENTITY_CAR_UUID,
        clientUuid: TEST_RENTAL_ENTITY_CLIENT_UUID,
        dayPrice: Money::fromCents(5000),
        period: RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-19 10:00:00'),
        status: $status,
        pickUp: $pickUp,
        dropOff: $dropOff,
        uuid: TEST_RENTAL_UUID,
    );
}

function pickUpAt(int $km = 1000): PickUp
{
    return PickUp::at($km, new DateTimeImmutable('2026-03-09 10:30:00 UTC'));
}

function dropOffAt(string $moment, int $km = 1500): DropOff
{
    return DropOff::at($km, new DateTimeImmutable($moment.' UTC'));
}

it('creates a reservation without pick-up and drop-off', function () {
    $dayPrice = Money::fromCents(5000);
    $period = RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-19 10:00:00');

    $rental = Rental::new(Uuid::fromString(TEST_RENTAL_UUID), Uuid::fromString(TEST_RENTAL_ENTITY_CAR_UUID), Uuid::fromString(TEST_RENTAL_ENTITY_CLIENT_UUID), $dayPrice, $period);

    expect($rental->uuid->value)->toBe(TEST_RENTAL_UUID)
        ->and($rental->carUuid->value)->toBe(TEST_RENTAL_ENTITY_CAR_UUID)
        ->and($rental->clientUuid->value)->toBe(TEST_RENTAL_ENTITY_CLIENT_UUID)
        ->and($rental->dayPrice)->toBe($dayPrice)
        ->and($rental->period)->toBe($period)
        ->and($rental->status)->toBe(RentalStatus::RESERVED)
        ->and($rental->pickUp)->toBeNull()
        ->and($rental->dropOff)->toBeNull();
});

it('restores a rental with its lifecycle data', function () {
    $pickUp = pickUpAt();
    $dropOff = dropOffAt('2026-03-19 09:00:00');

    $rental = restoredRental(RentalStatus::RETURNED, $pickUp, $dropOff);

    expect($rental->uuid->value)->toBe(TEST_RENTAL_UUID)
        ->and($rental->status)->toBe(RentalStatus::RETURNED)
        ->and($rental->pickUp)->toBe($pickUp)
        ->and($rental->dropOff)->toBe($dropOff);
});

it('charges the day price for every started day of the contracted period', function (string $endDate, int $expectedTotalCents) {
    expect(reservedRental($endDate)->totalPrice()->cents)->toBe($expectedTotalCents);
})->with([
    'ten exact days' => ['2026-03-19 10:00:00', 50000],
    'two days and one hour' => ['2026-03-11 11:00:00', 15000],
    'same start and end charges the minimum of one day' => ['2026-03-09 10:00:00', 5000],
]);

it('picks up a reserved rental', function () {
    $pickUp = pickUpAt();

    $activeRental = reservedRental()->pickUp($pickUp);

    expect($activeRental->status)->toBe(RentalStatus::ACTIVE)
        ->and($activeRental->pickUp)->toBe($pickUp)
        ->and($activeRental->dropOff)->toBeNull()
        ->and($activeRental->uuid->value)->toBe(TEST_RENTAL_UUID);
});

it('picks up only reserved rentals', function (RentalStatus $status) {
    restoredRental($status, pickUpAt())->pickUp(pickUpAt());
})->with([
    'active' => RentalStatus::ACTIVE,
    'returned' => RentalStatus::RETURNED,
    'canceled' => RentalStatus::CANCELED,
])->throws(RentalDomainException::class, RentalError::CANNOT_PICK_UP->message(), RentalError::CANNOT_PICK_UP->value);

it('returns an active rental', function () {
    $pickUp = pickUpAt();
    $dropOff = dropOffAt('2026-03-19 09:00:00');

    $returnedRental = restoredRental(RentalStatus::ACTIVE, $pickUp)->returnCar($dropOff);

    expect($returnedRental->status)->toBe(RentalStatus::RETURNED)
        ->and($returnedRental->pickUp)->toBe($pickUp)
        ->and($returnedRental->dropOff)->toBe($dropOff);
});

it('accepts a final km equal to the initial km', function () {
    $returnedRental = restoredRental(RentalStatus::ACTIVE, pickUpAt(1000))->returnCar(dropOffAt('2026-03-19 09:00:00', 1000));

    expect($returnedRental->dropOff?->km)->toBe(1000);
});

it('rejects a final km below the initial km', function () {
    restoredRental(RentalStatus::ACTIVE, pickUpAt(1000))->returnCar(dropOffAt('2026-03-19 09:00:00', 999));
})->throws(
    RentalDomainException::class,
    RentalError::FINAL_KM_LESS_THAN_INITIAL->message(),
    RentalError::FINAL_KM_LESS_THAN_INITIAL->value,
);

it('returns only active rentals with a pick-up', function (RentalStatus $status, ?PickUp $pickUp) {
    restoredRental($status, $pickUp)->returnCar(dropOffAt('2026-03-19 09:00:00'));
})->with([
    'reserved' => [RentalStatus::RESERVED, null],
    'returned' => [RentalStatus::RETURNED, pickUpAt()],
    'canceled' => [RentalStatus::CANCELED, null],
    'active without pick-up' => [RentalStatus::ACTIVE, null],
])->throws(RentalDomainException::class, RentalError::CANNOT_RETURN->message(), RentalError::CANNOT_RETURN->value);

it('charges the real days when returned after the contracted end', function (string $returnedAt, int $expectedTotalCents) {
    $returnedRental = restoredRental(RentalStatus::ACTIVE, pickUpAt())->returnCar(dropOffAt($returnedAt));

    expect($returnedRental->totalPrice()->cents)->toBe($expectedTotalCents);
})->with([
    'returned early pays the contracted days' => ['2026-03-12 10:00:00', 50000],
    'returned exactly at the end' => ['2026-03-19 10:00:00', 50000],
    'returned one second late starts a new day' => ['2026-03-19 10:00:01', 55000],
    'returned two days late' => ['2026-03-21 10:00:00', 60000],
]);

it('cancels a reserved rental', function () {
    $canceledRental = reservedRental()->cancel();

    expect($canceledRental->status)->toBe(RentalStatus::CANCELED)
        ->and($canceledRental->uuid->value)->toBe(TEST_RENTAL_UUID);
});

it('cancels only reserved rentals', function (RentalStatus $status) {
    restoredRental($status, pickUpAt())->cancel();
})->with([
    'active' => RentalStatus::ACTIVE,
    'returned' => RentalStatus::RETURNED,
    'canceled' => RentalStatus::CANCELED,
])->throws(RentalDomainException::class, RentalError::CANNOT_CANCEL->message(), RentalError::CANNOT_CANCEL->value);

it('changes the reservation data keeping uuid and status', function () {
    $dayPrice = Money::fromCents(7000);
    $period = RentalPeriod::fromStrings('2026-04-01 10:00:00', '2026-04-03 10:00:00');

    $changedRental = reservedRental()->changeReservation(Uuid::fromString('66666666-6666-4666-8666-666666666666'), Uuid::fromString('77777777-7777-4777-8777-777777777777'), $dayPrice, $period);

    expect($changedRental->uuid->value)->toBe(TEST_RENTAL_UUID)
        ->and($changedRental->status)->toBe(RentalStatus::RESERVED)
        ->and($changedRental->carUuid->value)->toBe('66666666-6666-4666-8666-666666666666')
        ->and($changedRental->clientUuid->value)->toBe('77777777-7777-4777-8777-777777777777')
        ->and($changedRental->dayPrice)->toBe($dayPrice)
        ->and($changedRental->period)->toBe($period);
});

it('changes only reserved rentals', function (RentalStatus $status) {
    $rental = restoredRental($status, pickUpAt());

    $rental->changeReservation($rental->carUuid, $rental->clientUuid, $rental->dayPrice, $rental->period);
})->with([
    'active' => RentalStatus::ACTIVE,
    'returned' => RentalStatus::RETURNED,
    'canceled' => RentalStatus::CANCELED,
])->throws(RentalDomainException::class, RentalError::CANNOT_EDIT->message(), RentalError::CANNOT_EDIT->value);

it('allows deleting rentals that are not active', function (RentalStatus $status) {
    restoredRental($status, pickUpAt())->ensureCanBeDeleted();

    expect(true)->toBeTrue();
})->with([
    'reserved' => RentalStatus::RESERVED,
    'returned' => RentalStatus::RETURNED,
    'canceled' => RentalStatus::CANCELED,
]);

it('does not allow deleting an active rental', function () {
    restoredRental(RentalStatus::ACTIVE, pickUpAt())->ensureCanBeDeleted();
})->throws(
    RentalDomainException::class,
    RentalError::CANNOT_DELETE_ACTIVE->message(),
    RentalError::CANNOT_DELETE_ACTIVE->value,
);

it('rejects restoring a rental with a malformed uuid', function (array $malformedUuids) {
    Rental::restore(...[
        'carUuid' => TEST_RENTAL_ENTITY_CAR_UUID,
        'clientUuid' => TEST_RENTAL_ENTITY_CLIENT_UUID,
        'dayPrice' => Money::fromCents(5000),
        'period' => RentalPeriod::fromStrings('2026-03-09 10:00:00', '2026-03-19 10:00:00'),
        'status' => RentalStatus::RESERVED,
        'pickUp' => null,
        'dropOff' => null,
        'uuid' => TEST_RENTAL_UUID,
        ...$malformedUuids,
    ]);
})->with([
    'rental uuid' => [['uuid' => 'not-a-uuid']],
    'car uuid' => [['carUuid' => 'not-a-uuid']],
    'client uuid' => [['clientUuid' => 'not-a-uuid']],
])->throws(SharedDomainException::class, SharedError::INVALID_UUID->message());
