<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\ValueObjects;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use DateTimeImmutable;
use DateTimeZone;

final readonly class RentalPeriod
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    private const int SECONDS_PER_DAY = 86400;

    private const int MINIMUM_DAYS = 1;

    private function __construct(
        private DateTimeImmutable $startAt,
        private DateTimeImmutable $endAt,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public static function fromStrings(string $startDate, string $endDate): self
    {
        $startAt = self::parseDateTime($startDate);
        $endAt = self::parseDateTime($endDate);

        if ($startAt > $endAt) {
            throw new RentalDomainException(RentalError::INVALID_DATE_INTERVAL);
        }

        return new self($startAt, $endAt);
    }

    public function days(): int
    {
        $elapsedSeconds = $this->endAt->getTimestamp() - $this->startAt->getTimestamp();
        $startedDays = (int) ceil($elapsedSeconds / self::SECONDS_PER_DAY);

        return max(self::MINIMUM_DAYS, $startedDays);
    }

    public function startDate(): string
    {
        return $this->startAt->format(self::DATE_FORMAT);
    }

    public function endDate(): string
    {
        return $this->endAt->format(self::DATE_FORMAT);
    }

    /**
     * @throws RentalDomainException
     */
    private static function parseDateTime(string $dateString): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat(self::DATE_FORMAT, $dateString, new DateTimeZone('UTC'));
        if ($date === false || $date->format(self::DATE_FORMAT) !== $dateString) {
            throw new RentalDomainException(RentalError::INVALID_DATE_FORMAT);
        }

        return $date;
    }
}
