<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Entity;

use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\DropOff;
use App\Core\Rental\Domain\ValueObjects\PickUp;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class Rental
{
    private function __construct(
        public Uuid $uuid,
        public Uuid $carUuid,
        public Uuid $clientUuid,
        public Money $dayPrice,
        public RentalPeriod $period,
        public RentalStatus $status,
        public ?PickUp $pickUp,
        public ?DropOff $dropOff,
    ) {}

    public static function new(
        Uuid $uuid,
        Uuid $carUuid,
        Uuid $clientUuid,
        Money $dayPrice,
        RentalPeriod $period,
    ): self {
        return new self($uuid, $carUuid, $clientUuid, $dayPrice, $period, RentalStatus::RESERVED, null, null);
    }

    /**
     * @throws SharedDomainException
     */
    public static function restore(
        string $carUuid,
        string $clientUuid,
        Money $dayPrice,
        RentalPeriod $period,
        RentalStatus $status,
        ?PickUp $pickUp,
        ?DropOff $dropOff,
        string $uuid,
    ): self {
        return new self(
            Uuid::fromString($uuid),
            Uuid::fromString($carUuid),
            Uuid::fromString($clientUuid),
            $dayPrice,
            $period,
            $status,
            $pickUp,
            $dropOff,
        );
    }

    /**
     * @throws RentalDomainException
     */
    public function pickUp(PickUp $pickUp): self
    {
        $this->ensureStatus(RentalStatus::RESERVED, RentalError::CANNOT_PICK_UP);

        return $this->withLifecycle(RentalStatus::ACTIVE, $pickUp, null);
    }

    /**
     * @throws RentalDomainException
     */
    public function returnCar(DropOff $dropOff): self
    {
        $pickUp = $this->activePickUp();

        if ($dropOff->km < $pickUp->km) {
            throw new RentalDomainException(RentalError::FINAL_KM_LESS_THAN_INITIAL);
        }

        return $this->withLifecycle(RentalStatus::RETURNED, $pickUp, $dropOff);
    }

    /**
     * @throws RentalDomainException
     */
    public function cancel(): self
    {
        $this->ensureStatus(RentalStatus::RESERVED, RentalError::CANNOT_CANCEL);

        return $this->withLifecycle(RentalStatus::CANCELED, null, null);
    }

    /**
     * @throws RentalDomainException
     */
    public function changeReservation(Uuid $carUuid, Uuid $clientUuid, Money $dayPrice, RentalPeriod $period): self
    {
        $this->ensureStatus(RentalStatus::RESERVED, RentalError::CANNOT_EDIT);

        return new self($this->uuid, $carUuid, $clientUuid, $dayPrice, $period, $this->status, null, null);
    }

    /**
     * @throws RentalDomainException
     */
    public function ensureCanBeDeleted(): void
    {
        if ($this->status === RentalStatus::ACTIVE) {
            throw new RentalDomainException(RentalError::CANNOT_DELETE_ACTIVE);
        }
    }

    /**
     * @throws SharedDomainException
     */
    public function totalPrice(): Money
    {
        return $this->dayPrice->multiply($this->chargedPeriod()->days());
    }

    private function chargedPeriod(): RentalPeriod
    {
        if ($this->dropOff === null) {
            return $this->period;
        }

        return $this->dropOff->extendPeriod($this->period);
    }

    /**
     * @throws RentalDomainException
     */
    private function activePickUp(): PickUp
    {
        if ($this->status !== RentalStatus::ACTIVE || $this->pickUp === null) {
            throw new RentalDomainException(RentalError::CANNOT_RETURN);
        }

        return $this->pickUp;
    }

    /**
     * @throws RentalDomainException
     */
    private function ensureStatus(RentalStatus $expectedStatus, RentalError $error): void
    {
        if ($this->status !== $expectedStatus) {
            throw new RentalDomainException($error);
        }
    }

    private function withLifecycle(RentalStatus $status, ?PickUp $pickUp, ?DropOff $dropOff): self
    {
        return new self($this->uuid, $this->carUuid, $this->clientUuid, $this->dayPrice, $this->period, $status, $pickUp, $dropOff);
    }
}
