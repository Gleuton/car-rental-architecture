<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const UNKNOWN_RENTAL_UUID = '11111111-1111-4111-8111-111111111111';

it('throws a domain not found error for an unknown rental', function (Closure $action) {
    $action(app(RentalRepositoryInterface::class));
})->with([
    'find' => [fn (RentalRepositoryInterface $repository) => $repository->findByUuid(UNKNOWN_RENTAL_UUID)],
    'delete' => [fn (RentalRepositoryInterface $repository) => $repository->deleteByUuid(UNKNOWN_RENTAL_UUID)],
    'update' => [function (RentalRepositoryInterface $repository) {
        $rental = $repository->findByUuid(Rental::factory()->create()->uuid);
        Rental::query()->whereKey($rental->uuid)->delete();
        $repository->update($rental);
    }],
])->throws(RentalNotFoundException::class, 'Rental not found');
