<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\ValueObjects;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use DateTimeImmutable;
use DateTimeZone;

final readonly class DriverLicense
{
    private const int NUMBER_LENGTH = 11;

    private const string DATE_FORMAT = 'Y-m-d';

    private function __construct(
        public string $number,
        private string $expirationDate,
    ) {}

    /**
     * @throws ClientDomainException
     */
    public static function from(string $number, string $expiresAt): self
    {
        return new self(self::parseNumber($number), self::parseExpiration($expiresAt));
    }

    public function isValidOn(DateTimeImmutable $moment): bool
    {
        $momentDate = $moment->setTimezone(new DateTimeZone('UTC'))->format(self::DATE_FORMAT);

        return $momentDate <= $this->expirationDate;
    }

    public function expiresAt(): string
    {
        return $this->expirationDate;
    }

    /**
     * @throws ClientDomainException
     */
    private static function parseNumber(string $number): string
    {
        $digits = Digits::extract($number);

        if (strlen($digits) !== self::NUMBER_LENGTH) {
            throw new ClientDomainException(ClientError::INVALID_DRIVER_LICENSE_NUMBER);
        }

        return $digits;
    }

    /**
     * @throws ClientDomainException
     */
    private static function parseExpiration(string $expiresAt): string
    {
        $date = DateTimeImmutable::createFromFormat(self::DATE_FORMAT, $expiresAt, new DateTimeZone('UTC'));

        if ($date === false || $date->format(self::DATE_FORMAT) !== $expiresAt) {
            throw new ClientDomainException(ClientError::INVALID_DRIVER_LICENSE_EXPIRATION);
        }

        return $expiresAt;
    }
}
