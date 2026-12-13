<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\ValueObjects;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;

final readonly class Email
{
    private function __construct(public string $value) {}

    /**
     * @throws ClientDomainException
     */
    public static function fromString(string $value): self
    {
        $normalizedEmail = mb_strtolower(trim($value));

        if (filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new ClientDomainException(ClientError::INVALID_EMAIL);
        }

        return new self($normalizedEmail);
    }
}
