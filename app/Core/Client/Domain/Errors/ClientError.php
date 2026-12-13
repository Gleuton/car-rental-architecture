<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Errors;

enum ClientError: int
{
    case INVALID_NAME = 8001;
    case NAME_TOO_LONG = 8002;
    case INVALID_CPF = 8003;

    public function message(): string
    {
        return match ($this) {
            self::INVALID_NAME => 'Client name cannot be empty',
            self::NAME_TOO_LONG => 'Client name must not exceed 255 characters',
            self::INVALID_CPF => 'Invalid CPF',
        };
    }
}
