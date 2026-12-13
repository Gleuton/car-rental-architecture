<?php

declare(strict_types=1);

use App\Core\Car\Application\Listeners\MarkCarAsRentedOnPickUp;
use App\Core\Car\Domain\Entity\Car;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Rental\Domain\Events\CarPickedUp;

it('marks the picked up car as unavailable', function () {
    $carUuid = '11111111-1111-4111-8111-111111111111';
    $car = Car::restore('22222222-2222-4222-8222-222222222222', 'ABC1D23', 'Red', true, 10000, $carUuid);
    $repository = Mockery::mock(CarRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->with($carUuid)->once()->andReturn($car);
    $repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Car $updatedCar): bool => $updatedCar->uuid->value === $carUuid
            && $updatedCar->isAvailable() === false
            && $updatedCar->km() === 10000))
        ->andReturnArg(0);

    (new MarkCarAsRentedOnPickUp($repository))->handle(new CarPickedUp($carUuid));
});
