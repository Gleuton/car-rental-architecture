<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\UpdateRentalDTO;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;

readonly class UpdateRentalUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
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

        return $this->repository->update($updatedRental);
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
