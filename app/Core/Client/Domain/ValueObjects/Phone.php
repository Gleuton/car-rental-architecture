<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\ValueObjects;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;

final readonly class Phone
{
    private const int LANDLINE_LENGTH = 10;

    private const int MOBILE_LENGTH = 11;

    private function __construct(public string $value) {}

    /**
     * @throws ClientDomainException
     */
    public static function fromString(string $value): self
    {
        $digits = Digits::extract($value);

        if (! in_array(strlen($digits), [self::LANDLINE_LENGTH, self::MOBILE_LENGTH], true)) {
            throw new ClientDomainException(ClientError::INVALID_PHONE);
        }

        return new self($digits);
    }

    /**
     * @throws ClientDomainException
     */
    public static function fromOptionalString(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return self::fromString($value);
    }
}
