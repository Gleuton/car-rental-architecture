<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\ValueObjects;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use DateTimeImmutable;
use DateTimeZone;

final readonly class DropOff
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    private function __construct(
        public int $km,
        private DateTimeImmutable $moment,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public static function at(int $km, DateTimeImmutable $moment): self
    {
        if ($km < 0) {
            throw new RentalDomainException(RentalError::INVALID_FINAL_KM);
        }

        return new self($km, $moment->setTimezone(new DateTimeZone('UTC')));
    }

    public function extendPeriod(RentalPeriod $period): RentalPeriod
    {
        return $period->extendedUntil($this->moment);
    }

    public function moment(): string
    {
        return $this->moment->format(self::DATE_FORMAT);
    }
}
