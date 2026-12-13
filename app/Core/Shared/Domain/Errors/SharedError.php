<?php

declare(strict_types=1);

namespace App\Core\Shared\Domain\Errors;

enum SharedError: int
{
    case INVALID_UUID = 1001;
    case NEGATIVE_MONEY = 1002;

    public function message(): string
    {
        return match ($this) {
            self::INVALID_UUID => 'Invalid UUID format',
            self::NEGATIVE_MONEY => 'Money amount cannot be negative',
        };
    }
}
