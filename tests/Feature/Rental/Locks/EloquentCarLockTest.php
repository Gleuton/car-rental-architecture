<?php

declare(strict_types=1);

use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Infra\Locks\EloquentCarLock;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Support\Facades\DB;

function sqlIssuedByLockingTheCar(string $carUuid): string
{
    $connection = DB::connection();
    $connection->setQueryGrammar(new PostgresGrammar($connection));

    $issuedQueries = $connection->pretend(
        static fn () => app(CarLockInterface::class)->lock(Uuid::fromString($carUuid)),
    );

    return $issuedQueries[0]['query'];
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
