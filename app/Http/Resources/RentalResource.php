<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Rental\Domain\Collection\RentalCollection;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\Pagination\PaginatedResult;

/**
 * @phpstan-type RentalPayload array{uuid: string, carUuid: string, clientUuid: string, dayPriceCents: int, startDate: string, endDate: string, status: string, initialKm: int|null, pickedUpAt: string|null, finalKm: int|null, returnedAt: string|null, totalPriceCents: int}
 *
 * @phpstan-import-type PaginationMeta from PaginationMetaResource
 */
class RentalResource
{
    /**
     * @return RentalPayload
     *
     * @throws SharedDomainException
     */
    public static function toArray(Rental $rental): array
    {
        return [
            'uuid' => $rental->uuid->value,
            'carUuid' => $rental->carUuid->value,
            'clientUuid' => $rental->clientUuid->value,
            'dayPriceCents' => $rental->dayPrice->cents,
            'startDate' => $rental->period->startDate(),
            'endDate' => $rental->period->endDate(),
            'status' => $rental->status->value,
            'initialKm' => $rental->pickUp?->km,
            'pickedUpAt' => $rental->pickUp?->moment(),
            'finalKm' => $rental->dropOff?->km,
            'returnedAt' => $rental->dropOff?->moment(),
            'totalPriceCents' => $rental->totalPrice()->cents,
        ];
    }

    /**
     * @param PaginatedResult<RentalCollection> $rentals
     *
     * @return array{data: list<RentalPayload>, meta: PaginationMeta}
     *
     * @throws SharedDomainException
     */
    public static function PaginatedToArray(PaginatedResult $rentals): array
    {
        $items = array_map(static fn (Rental $rental) => self::toArray($rental), $rentals->items->all());

        return [
            'data' => $items,
            'meta' => PaginationMetaResource::toArray($rentals),
        ];
    }
}
