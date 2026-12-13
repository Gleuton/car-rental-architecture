<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\CreateRentalDTO;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\Roles\CarIsAvailableRole;
use App\Core\Rental\Domain\Roles\ExistsCarRole;
use App\Core\Rental\Domain\Roles\ExistsClientRole;
use App\Core\Rental\Domain\Roles\NoOverlappingRentalRole;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\ValueObjects\Money;

readonly class CreateRentalUseCase
{
    public function __construct(
        private RentalRepositoryInterface $rentalRepository,
        private UuidGeneratorInterface $uuidGenerator,
        private ExistsClientRole $existsClientRole,
        private ExistsCarRole $existsCarRole,
        private CarIsAvailableRole $carIsAvailableRole,
        private NoOverlappingRentalRole $noOverlappingRentalRole,
    ) {}

    /**
     * @throws RentalDomainException
     * @throws SharedDomainException
     */
    public function execute(CreateRentalDTO $dto): Rental
    {
        $rental = Rental::new(
            $this->uuidGenerator->generate(),
            $dto->carUuid,
            $dto->clientUuid,
            Money::fromCents($dto->dayPriceCents),
            RentalPeriod::fromStrings($dto->startDate, $dto->endDate),
            $dto->initialKm,
            $dto->finalKm,
        );

        $this->existsClientRole->validate($rental->clientUuid);
        $this->existsCarRole->validate($rental->carUuid);
        $this->carIsAvailableRole->validate($rental->carUuid);
        $this->noOverlappingRentalRole->validate($rental->carUuid, $rental->period);

        return $this->rentalRepository->save($rental);
    }
}
