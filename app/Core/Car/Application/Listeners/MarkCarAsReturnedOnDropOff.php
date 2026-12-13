<?php

declare(strict_types=1);

namespace App\Core\Car\Application\Listeners;

use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Rental\Domain\Events\CarReturned;

readonly class MarkCarAsReturnedOnDropOff
{
    public function __construct(
        private CarRepositoryInterface $repository,
    ) {}

    /**
     * @throws CarDomainException
     */
    public function handle(CarReturned $event): void
    {
        $car = $this->repository->findByUuid($event->carUuid);

        $this->repository->update($car->returnFromRental($event->finalKm));
    }
}
