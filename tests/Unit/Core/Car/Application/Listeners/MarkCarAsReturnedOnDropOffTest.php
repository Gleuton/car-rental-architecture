<?php

declare(strict_types=1);

use App\Core\Car\Application\Listeners\MarkCarAsReturnedOnDropOff;
use App\Core\Car\Domain\Entity\Car;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Rental\Domain\Events\CarReturned;

beforeEach(function () {
    $this->carUuid = '11111111-1111-4111-8111-111111111111';
    $this->car = Car::restore('22222222-2222-4222-8222-222222222222', 'ABC1D23', 'Red', false, 10000, $this->carUuid);
    $this->repository = Mockery::mock(CarRepositoryInterface::class);
    $this->repository->shouldReceive('findByUuid')->with($this->carUuid)->andReturn($this->car);
});

it('marks the returned car as available with the final km', function () {
    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(fn (Car $updatedCar): bool => $updatedCar->uuid->value === $this->carUuid
            && $updatedCar->isAvailable() === true
            && $updatedCar->km() === 10350))
        ->andReturnArg(0);

    (new MarkCarAsReturnedOnDropOff($this->repository))->handle(new CarReturned($this->carUuid, 10350));
});

it('does not update the car when the final km is below its km', function () {
    $this->repository->shouldNotReceive('update');

    (new MarkCarAsReturnedOnDropOff($this->repository))->handle(new CarReturned($this->carUuid, 9999));
})->throws(CarDomainException::class, 'Car km cannot decrease');
