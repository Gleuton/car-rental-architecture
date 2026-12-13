<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\ValueObjects;

use App\Core\Car\Domain\Errors\CarError;
use App\Core\Car\Domain\Exceptions\CarDomainException;

readonly class Mileage
{
    /**
     * @throws CarDomainException
     */
    public function __construct(public int $mileage)
    {
        $this->validate();
    }

    /**
     * @throws CarDomainException
     */
    public function advanceTo(int $km): self
    {
        if ($km < $this->mileage) {
            throw new CarDomainException(CarError::KM_CANNOT_DECREASE);
        }

        return new self($km);
    }

    /**
     * @throws CarDomainException
     */
    private function validate(): void
    {
        if ($this->mileage < 0) {
            throw new CarDomainException(CarError::INVALID_KM);
        }
    }
}
