<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\ReturnCarDTO;
use App\Core\Rental\Application\Identity\ExistingRentalUuid;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Events\CarReturned;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\DropOff;
use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;

readonly class ReturnCarUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
        private ClockInterface $clock,
        private DomainEventDispatcherInterface $events,
        private CarLockInterface $carLock,
        private TransactionManagerInterface $transaction,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function execute(ReturnCarDTO $dto): Rental
    {
        return $this->transaction->run(fn (): Rental => $this->returnLockedRental($dto));
    }

    /**
     * @throws RentalDomainException
     */
    private function returnLockedRental(ReturnCarDTO $dto): Rental
    {
        $this->carLock->lockCarOfRental(ExistingRentalUuid::fromString($dto->uuid));
        $rental = $this->repository->findByUuid($dto->uuid);

        $returnedRental = $rental->returnCar(DropOff::at($dto->finalKm, $this->clock->now()));

        return $this->saveAndAnnounce($returnedRental, $dto->finalKm);
    }

    private function saveAndAnnounce(Rental $returnedRental, int $finalKm): Rental
    {
        $savedRental = $this->repository->update($returnedRental);
        $this->events->dispatch(new CarReturned($savedRental->carUuid->value, $finalKm));

        return $savedRental;
    }
}
