<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\UpdateRentalDTO;
use App\Core\Rental\Application\Identity\ExistingRentalUuid;
use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\ExistsCarRole;
use App\Core\Rental\Domain\Roles\ExistsClientRole;
use App\Core\Rental\Domain\Roles\NoOverlappingRentalRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class UpdateRentalUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
        private ExistsClientRole $existsClientRole,
        private ExistsCarRole $existsCarRole,
        private NoOverlappingRentalRole $noOverlappingRentalRole,
        private CarLockInterface $carLock,
        private TransactionManagerInterface $transaction,
    ) {}

    /**
     * @throws RentalDomainException
     * @throws SharedDomainException
     */
    public function execute(UpdateRentalDTO $dto): Rental
    {
        return $this->transaction->run(fn (): Rental => $this->changeLockedReservation($dto));
    }

    /**
     * @throws RentalDomainException
     * @throws SharedDomainException
     */
    private function changeLockedReservation(UpdateRentalDTO $dto): Rental
    {
        $this->lockCarsInvolved($dto);
        $rental = $this->repository->findByUuid($dto->uuid);

        $updatedRental = $rental->changeReservation(
            carUuid: Uuid::fromString($dto->carUuid ?? $rental->carUuid->value),
            clientUuid: Uuid::fromString($dto->clientUuid ?? $rental->clientUuid->value),
            dayPrice: $this->resolveDayPrice($dto, $rental),
            period: $this->resolvePeriod($dto, $rental),
        );

        $this->validateChangedClient($rental, $updatedRental);
        $this->validateChangedCar($rental, $updatedRental);
        $this->validateChangedSchedule($rental, $updatedRental);

        return $this->repository->update($updatedRental);
    }

    /**
     * @throws RentalDomainException
     * @throws SharedDomainException
     */
    private function lockCarsInvolved(UpdateRentalDTO $dto): void
    {
        $rentalUuid = ExistingRentalUuid::fromString($dto->uuid);
        if ($dto->carUuid === null) {
            $this->carLock->lockCarOfRental($rentalUuid);

            return;
        }

        $this->carLock->lockCarOfRental($rentalUuid, Uuid::fromString($dto->carUuid));
    }

    /**
     * @throws RentalDomainException
     */
    private function validateChangedClient(Rental $currentRental, Rental $updatedRental): void
    {
        if ($updatedRental->clientUuid->equals($currentRental->clientUuid)) {
            return;
        }

        $this->existsClientRole->validate($updatedRental->clientUuid);
    }

    /**
     * @throws RentalDomainException
     */
    private function validateChangedCar(Rental $currentRental, Rental $updatedRental): void
    {
        if ($updatedRental->carUuid->equals($currentRental->carUuid)) {
            return;
        }

        $this->existsCarRole->validate($updatedRental->carUuid);
    }

    /**
     * @throws RentalDomainException
     */
    private function validateChangedSchedule(Rental $currentRental, Rental $updatedRental): void
    {
        $keepsCar = $updatedRental->carUuid->equals($currentRental->carUuid);
        if ($keepsCar && $updatedRental->period->equals($currentRental->period)) {
            return;
        }

        $this->noOverlappingRentalRole->validate(
            $updatedRental->carUuid,
            $updatedRental->period,
            $currentRental->uuid,
        );
    }

    /**
     * @throws SharedDomainException
     */
    private function resolveDayPrice(UpdateRentalDTO $dto, Rental $rental): Money
    {
        if ($dto->dayPriceCents === null) {
            return $rental->dayPrice;
        }

        return Money::fromCents($dto->dayPriceCents);
    }

    /**
     * @throws RentalDomainException
     */
    private function resolvePeriod(UpdateRentalDTO $dto, Rental $rental): RentalPeriod
    {
        $currentPeriod = $rental->period;

        return RentalPeriod::fromStrings(
            $dto->startDate ?? $currentPeriod->startDate(),
            $dto->endDate ?? $currentPeriod->endDate(),
        );
    }
}
