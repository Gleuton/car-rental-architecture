<?php

declare(strict_types=1);

use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Infra\Locks\EloquentCarLock;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Car;
use App\Models\Rental;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function sqlIssuedInPostgresBy(Closure $locking): string
{
    $connection = DB::connection();
    $connection->setQueryGrammar(new PostgresGrammar($connection));

    return $connection->pretend($locking)[0]['query'];
}

function sqlIssuedByLockingTheCar(string $carUuid): string
{
    return sqlIssuedInPostgresBy(static fn () => app(CarLockInterface::class)->lock(Uuid::fromString($carUuid)));
}

function sqlIssuedByLockingTheCarOfRental(string $rentalUuid, string $otherCarUuid): string
{
    return sqlIssuedInPostgresBy(static fn () => app(CarLockInterface::class)->lockCarOfRental(
        Uuid::fromString($rentalUuid),
        Uuid::fromString($otherCarUuid),
    ));
}

it('is bound to the eloquent implementation', function () {
    expect(app(CarLockInterface::class))->toBeInstanceOf(EloquentCarLock::class);
});

it('reads the car row for update so concurrent operations on the same car wait for each other', function () {
    $carUuid = '11111111-1111-4111-8111-111111111111';

    expect(sqlIssuedByLockingTheCar($carUuid))
        ->toContain('from "cars"')
        ->toContain("where \"cars\".\"uuid\" = '{$carUuid}'")
        ->toEndWith('for update');
});

it('locks the car of a rental and the other requested cars in one statement ordered by uuid', function () {
    $rentalUuid = '22222222-2222-4222-8222-222222222222';
    $otherCarUuid = '33333333-3333-4333-8333-333333333333';

    expect(sqlIssuedByLockingTheCarOfRental($rentalUuid, $otherCarUuid))
        ->toContain('from "cars"')
        ->toContain("\"cars\".\"uuid\" in (select \"car_uuid\" from \"rentals\" where \"rentals\".\"uuid\" = '{$rentalUuid}')")
        ->toContain("or \"cars\".\"uuid\" in ('{$otherCarUuid}')")
        ->toContain('order by "uuid" asc')
        ->toEndWith('for update');
});

it('locks the car of a rental against the real schema', function () {
    $rental = Rental::factory()->create();
    $otherCar = Car::factory()->create();

    app(CarLockInterface::class)->lockCarOfRental(Uuid::fromString($rental->uuid), Uuid::fromString($otherCar->uuid));

})->throwsNoExceptions();
