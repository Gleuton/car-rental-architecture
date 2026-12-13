<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\ValueObjects;

final class Digits
{
    public static function extract(string $value): string
    {
        return implode('', array_filter(str_split($value), ctype_digit(...)));
    }
}
