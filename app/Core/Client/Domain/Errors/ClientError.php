<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Errors;

enum ClientError: int
{
    case INVALID_NAME = 8001;
    case NAME_TOO_LONG = 8002;
    case INVALID_CPF = 8003;
    case CPF_ALREADY_EXISTS = 8004;
    case INVALID_EMAIL = 8005;
    case INVALID_PHONE = 8006;
    case INVALID_DRIVER_LICENSE_NUMBER = 8007;
    case INVALID_DRIVER_LICENSE_EXPIRATION = 8008;
    case HAS_RENTALS = 8009;
    case NOT_FOUND = 8010;

    public function message(): string
    {
        return match ($this) {
            self::INVALID_NAME => 'Client name cannot be empty',
            self::NAME_TOO_LONG => 'Client name must not exceed 255 characters',
            self::INVALID_CPF => 'Invalid CPF',
            self::CPF_ALREADY_EXISTS => 'A client with this CPF already exists',
            self::INVALID_EMAIL => 'Invalid email address',
            self::INVALID_PHONE => 'Phone must have 10 or 11 digits',
            self::INVALID_DRIVER_LICENSE_NUMBER => 'Driver license number must have 11 digits',
            self::INVALID_DRIVER_LICENSE_EXPIRATION => 'Invalid driver license expiration date',
            self::HAS_RENTALS => 'Client has rentals and cannot be deleted',
            self::NOT_FOUND => 'Client not found',
        };
    }
}
