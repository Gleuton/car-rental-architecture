<?php

declare(strict_types=1);

namespace App\Core\Car\Application\Listeners;

use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Rental\Domain\Events\CarPickedUp;

readonly class MarkCarAsRentedOnPickUp
{
    public function __construct(
        private CarRepositoryInterface $repository,
    ) {}

    public function handle(CarPickedUp $event): void
    {
        $car = $this->repository->findByUuid($event->carUuid);

        $this->repository->update($car->markAsUnavailable());
    }
}
