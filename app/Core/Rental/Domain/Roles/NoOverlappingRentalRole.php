<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Roles;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class NoOverlappingRentalRole
{
    private const int PREPARATION_INTERVAL_IN_SECONDS = 7200;

    public function __construct(
        private RentalRepositoryInterface $repository,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function validate(Uuid $carUuid, RentalPeriod $period, ?Uuid $ignoredRentalUuid = null): void
    {
        $blockedWindow = $period->expandedBy(self::PREPARATION_INTERVAL_IN_SECONDS);

        if ($this->repository->existsOverlapping($carUuid, $blockedWindow, $ignoredRentalUuid)) {
            throw new RentalDomainException(RentalError::CAR_ALREADY_RENTED_IN_PERIOD);
        }
    }
}
