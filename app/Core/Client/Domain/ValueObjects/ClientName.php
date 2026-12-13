<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\ValueObjects;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;

final readonly class ClientName
{
    private const int MAXIMUM_LENGTH = 255;

    private function __construct(public string $value) {}

    /**
     * @throws ClientDomainException
     */
    public static function fromString(string $value): self
    {
        if (trim($value) === '') {
            throw new ClientDomainException(ClientError::INVALID_NAME);
        }

        if (mb_strlen($value) > self::MAXIMUM_LENGTH) {
            throw new ClientDomainException(ClientError::NAME_TOO_LONG);
        }

        return new self($value);
    }
}
