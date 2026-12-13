<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\UseCases;

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;

readonly class CancelRentalUseCase
{
    public function __construct(
        private RentalRepositoryInterface $repository,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function execute(RentalUuidDTO $dto): Rental
    {
        $rental = $this->repository->findByUuid($dto->uuid);

        return $this->repository->update($rental->cancel());
    }
}
