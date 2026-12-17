<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Application\Identity\ExistingRentalUuid;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Events\CarPickedUp;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Queries\CarMileageQueryInterface;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\CarIsAvailableRole;
use App\Core\Rental\Domain\Roles\ClientHasValidDriverLicenseRole;
use App\Core\Rental\Domain\ValueObjects\PickUp;
use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;

readonly class PickUpCarUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
        private CarMileageQueryInterface $carMileage,
        private CarIsAvailableRole $carIsAvailableRole,
        private ClientHasValidDriverLicenseRole $clientHasValidDriverLicenseRole,
        private ClockInterface $clock,
        private DomainEventDispatcherInterface $events,
        private CarLockInterface $carLock,
        private TransactionManagerInterface $transaction,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function execute(RentalUuidDTO $dto): Rental
    {
        return $this->transaction->run(fn (): Rental => $this->pickUpLockedRental($dto));
    }

    /**
     * @throws RentalDomainException
     */
    private function pickUpLockedRental(RentalUuidDTO $dto): Rental
    {
        $this->carLock->lockCarOfRental(ExistingRentalUuid::fromString($dto->uuid));
        $rental = $this->repository->findByUuid($dto->uuid);
        $now = $this->clock->now();

        $activeRental = $rental->pickUp(PickUp::at($this->carMileage->currentKm($rental->carUuid), $now));

        $this->carIsAvailableRole->validate($activeRental->carUuid);
        $this->clientHasValidDriverLicenseRole->validate($activeRental->clientUuid, $now);

        return $this->saveAndAnnounce($activeRental);
    }

    private function saveAndAnnounce(Rental $activeRental): Rental
    {
        $savedRental = $this->repository->update($activeRental);
        $this->events->dispatch(new CarPickedUp($savedRental->carUuid->value));

        return $savedRental;
    }
}
