<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Entity;

use App\Core\Car\Domain\Errors\CarModelError;
use App\Core\Car\Domain\Exceptions\CarModelDomainException;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Uuid;

class CarModel
{
    /**
     * @throws CarModelDomainException
     */
    private function __construct(
        public readonly Uuid $uuid,
        public readonly Uuid $brandUuid,
        public readonly ?string $brandName,
        public readonly string $name,
        public readonly string $image,
        public readonly int $doorsNumber,
        public readonly int $seatsNumber,
        public readonly bool $airbags,
        public readonly bool $abs,
    ) {
        $this->validateSeatsNumber();
        $this->validateDoorsNumber();
    }

    /**
     * @throws CarModelDomainException
     */
    public static function new(
        Uuid $uuid,
        Uuid $brandUuid,
        string $name,
        string $image,
        int $doorsNumber,
        int $seatsNumber,
        bool $airbags,
        bool $abs
    ): self {
        return new self($uuid, $brandUuid, null, $name, $image, $doorsNumber, $seatsNumber, $airbags, $abs);
    }

    /**
     * @throws CarModelDomainException
     * @throws SharedDomainException
     */
    public static function restore(
        string $brandUuid,
        string $name,
        string $image,
        int $doorsNumber,
        int $seatsNumber,
        bool $airbags,
        bool $abs,
        string $uuid,
        ?string $brandName = null,
    ): self {
        return new self(
            Uuid::fromString($uuid),
            Uuid::fromString($brandUuid),
            $brandName,
            $name,
            $image,
            $doorsNumber,
            $seatsNumber,
            $airbags,
            $abs,
        );
    }

    /**
     * @throws CarModelDomainException
     * @throws SharedDomainException
     */
    public function update(
        ?string $brandUuid,
        ?string $name,
        string $image,
        ?int $doorsNumber,
        ?int $seatsNumber,
        ?bool $airbags,
        ?bool $abs
    ): self {
        $newBrandUuid = Uuid::fromString($brandUuid ?? $this->brandUuid->value);
        $newName = $name ?? $this->name;
        $newDoorsNumber = $doorsNumber ?? $this->doorsNumber;
        $newSeatsNumber = $seatsNumber ?? $this->seatsNumber;
        $newAirbags = $airbags ?? $this->airbags;
        $newAbs = $abs ?? $this->abs;

        return new self(
            $this->uuid,
            $newBrandUuid,
            $this->brandName,
            $newName,
            $image,
            $newDoorsNumber,
            $newSeatsNumber,
            $newAirbags,
            $newAbs
        );
    }

    /**
     * @throws CarModelDomainException
     */
    private function validateSeatsNumber(): void
    {
        if ($this->seatsNumber < 2 || $this->seatsNumber > 7) {
            throw new CarModelDomainException(CarModelError::NUMBER_OF_SETS);
        }
    }

    /**
     * @throws CarModelDomainException
     */
    private function validateDoorsNumber(): void
    {
        if ($this->doorsNumber < 2 || $this->doorsNumber > 5) {
            throw new CarModelDomainException(CarModelError::DOORS_NUMBER);
        }
    }

    public function brandName(): ?string
    {
        return $this->brandName;
    }
}
