<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Entity;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;

class Rental
{
    /**
     * @throws RentalDomainException
     */
    private function __construct(
        public readonly string $uuid,
        public readonly string $carUuid,
        public readonly string $clientUuid,
        public readonly Money $dayPrice,
        public readonly RentalPeriod $period,
        public readonly int $initialKm,
        public readonly int $finalKm,
    ) {
        $this->validateMileage();
    }

    /**
     * @throws RentalDomainException
     */
    public static function new(
        Uuid $uuid,
        string $carUuid,
        string $clientUuid,
        Money $dayPrice,
        RentalPeriod $period,
        int $initialKm,
        int $finalKm,
    ): self {
        return new self(
            $uuid->value,
            $carUuid,
            $clientUuid,
            $dayPrice,
            $period,
            $initialKm,
            $finalKm,
        );
    }

    /**
     * @throws RentalDomainException
     */
    public static function restore(
        string $carUuid,
        string $clientUuid,
        Money $dayPrice,
        RentalPeriod $period,
        int $initialKm,
        int $finalKm,
        string $uuid,
    ): self {
        return new self(
            $uuid,
            $carUuid,
            $clientUuid,
            $dayPrice,
            $period,
            $initialKm,
            $finalKm
        );
    }

    /**
     * @throws SharedDomainException
     */
    public function totalPrice(): Money
    {
        return $this->dayPrice->multiply($this->period->days());
    }

    /**
     * @throws RentalDomainException
     */
    private function validateMileage(): void
    {
        if ($this->initialKm < 0) {
            throw new RentalDomainException(RentalError::INVALID_INITIAL_KM);
        }

        if ($this->finalKm < 0) {
            throw new RentalDomainException(RentalError::INVALID_FINAL_KM);
        }

        if ($this->finalKm < $this->initialKm) {
            throw new RentalDomainException(RentalError::FINAL_KM_LESS_THAN_INITIAL);
        }
    }
}
