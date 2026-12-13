<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Errors;

enum ClientError: int
{
    case INVALID_NAME = 8001;
    case NAME_TOO_LONG = 8002;
    case INVALID_CPF = 8003;
    case INVALID_EMAIL = 8005;
    case INVALID_PHONE = 8006;

    public function message(): string
    {
        return match ($this) {
            self::INVALID_NAME => 'Client name cannot be empty',
            self::NAME_TOO_LONG => 'Client name must not exceed 255 characters',
            self::INVALID_CPF => 'Invalid CPF',
            self::INVALID_EMAIL => 'Invalid email address',
            self::INVALID_PHONE => 'Phone must have 10 or 11 digits',
        };
    }
}
