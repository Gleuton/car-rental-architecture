<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\UpdateRentalDTO;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\CarIsAvailableRole;
use App\Core\Rental\Domain\Roles\ExistsCarRole;
use App\Core\Rental\Domain\Roles\ExistsClientRole;
use App\Core\Rental\Domain\Roles\NoOverlappingRentalRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;

readonly class UpdateRentalUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
        private ExistsClientRole $existsClientRole,
        private ExistsCarRole $existsCarRole,
        private CarIsAvailableRole $carIsAvailableRole,
        private NoOverlappingRentalRole $noOverlappingRentalRole,
    ) {}

    /**
     * @throws RentalDomainException
     * @throws SharedDomainException
     */
    public function execute(UpdateRentalDTO $dto): Rental
    {
        $rental = $this->repository->findByUuid($dto->uuid);

        $updatedRental = Rental::restore(
            carUuid: $dto->carUuid ?? $rental->carUuid,
            clientUuid: $dto->clientUuid ?? $rental->clientUuid,
            dayPrice: $this->resolveDayPrice($dto, $rental),
            period: $this->resolvePeriod($dto, $rental),
            initialKm: $dto->initialKm ?? $rental->initialKm,
            finalKm: $dto->finalKm ?? $rental->finalKm,
            uuid: $rental->uuid,
        );

        $this->validateChangedClient($rental, $updatedRental);
        $this->validateChangedCar($rental, $updatedRental);
        $this->validateChangedSchedule($rental, $updatedRental);

        return $this->repository->update($updatedRental);
    }

    /**
     * @throws RentalDomainException
     */
    private function validateChangedClient(Rental $currentRental, Rental $updatedRental): void
    {
        if ($updatedRental->clientUuid === $currentRental->clientUuid) {
            return;
        }

        $this->existsClientRole->validate($updatedRental->clientUuid);
    }

    /**
     * @throws RentalDomainException
     */
    private function validateChangedCar(Rental $currentRental, Rental $updatedRental): void
    {
        if ($updatedRental->carUuid === $currentRental->carUuid) {
            return;
        }

        $this->existsCarRole->validate($updatedRental->carUuid);
        $this->carIsAvailableRole->validate($updatedRental->carUuid);
    }

    /**
     * @throws RentalDomainException
     */
    private function validateChangedSchedule(Rental $currentRental, Rental $updatedRental): void
    {
        $keepsCar = $updatedRental->carUuid === $currentRental->carUuid;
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
