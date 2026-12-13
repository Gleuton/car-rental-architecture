<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Enums;

enum RentalStatus: string
{
    case RESERVED = 'reserved';
    case ACTIVE = 'active';
    case RETURNED = 'returned';
    case CANCELED = 'canceled';
}
