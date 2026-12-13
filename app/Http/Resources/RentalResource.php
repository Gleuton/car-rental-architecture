<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Entity\RentalCollection;
use App\Core\Shared\Application\Pagination\PaginatedResult;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;

class RentalResource
{
    /**
     * @throws SharedDomainException
     */
    public static function toArray(Rental $rental): array
    {
        return [
            'uuid' => $rental->uuid,
            'carUuid' => $rental->carUuid,
            'clientUuid' => $rental->clientUuid,
            'dayPriceCents' => $rental->dayPrice->cents,
            'startDate' => $rental->period->startDate(),
            'endDate' => $rental->period->endDate(),
            'initialKm' => $rental->initialKm,
            'finalKm' => $rental->finalKm,
            'totalPriceCents' => $rental->totalPrice()->cents,
        ];
    }

    /**
     * @param PaginatedResult<RentalCollection> $rentals
     *
     * @throws SharedDomainException
     */
    public static function PaginatedToArray(PaginatedResult $rentals): array
    {
        $items = array_map(static fn (Rental $rental) => self::toArray($rental), $rentals->items->all());

        return [
            'data' => $items,
            'meta' => [
                'current_page' => $rentals->page,
                'per_page' => $rentals->perPage,
                'total' => $rentals->total,
                'last_page' => $rentals->lastPage,
            ],
        ];
    }
}
