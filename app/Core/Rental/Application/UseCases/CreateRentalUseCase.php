<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\CreateRentalDTO;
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
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class CreateRentalUseCase
{
    public function __construct(
        private RentalRepositoryInterface $rentalRepository,
        private UuidGeneratorInterface $uuidGenerator,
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
    public function execute(CreateRentalDTO $dto): Rental
    {
        $rental = Rental::new(
            $this->uuidGenerator->generate(),
            Uuid::fromString($dto->carUuid),
            Uuid::fromString($dto->clientUuid),
            Money::fromCents($dto->dayPriceCents),
            RentalPeriod::fromStrings($dto->startDate, $dto->endDate),
        );

        return $this->transaction->run(fn (): Rental => $this->reserve($rental));
    }

    /**
     * @throws RentalDomainException
     */
    private function reserve(Rental $rental): Rental
    {
        $this->carLock->lock($rental->carUuid);
        $this->existsClientRole->validate($rental->clientUuid);
        $this->existsCarRole->validate($rental->carUuid);
        $this->noOverlappingRentalRole->validate($rental->carUuid, $rental->period);

        return $this->rentalRepository->save($rental);
    }
}
