<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\ReturnCarDTO;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Events\CarReturned;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\DropOff;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;

readonly class ReturnCarUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
        private ClockInterface $clock,
        private DomainEventDispatcherInterface $events,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function execute(ReturnCarDTO $dto): Rental
    {
        $rental = $this->repository->findByUuid($dto->uuid);

        $returnedRental = $rental->returnCar(DropOff::at($dto->finalKm, $this->clock->now()));

        $savedRental = $this->repository->update($returnedRental);
        $this->events->dispatch(new CarReturned($savedRental->carUuid->value, $dto->finalKm));

        return $savedRental;
    }
}
