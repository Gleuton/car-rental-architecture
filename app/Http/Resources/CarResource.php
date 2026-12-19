<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Car\Domain\Collection\CarCollection;
use App\Core\Car\Domain\Entity\Car;
use App\Core\Shared\Domain\Pagination\PaginatedResult;

/**
 * @phpstan-type CarPayload array{uuid: string, licensePlate: string, color: string, isAvailable: bool, carModelName: string|null, brandName: string|null, km: int}
 *
 * @phpstan-import-type PaginationMeta from PaginationMetaResource
 */
class CarResource
{
    /**
     * @return CarPayload
     */
    public static function CarToArray(Car $car): array
    {
        return [
            'uuid' => $car->uuid->value,
            'licensePlate' => $car->licensePlate(),
            'color' => $car->color(),
            'isAvailable' => $car->isAvailable(),
            'carModelName' => $car->carModelName(),
            'brandName' => $car->brandName(),
            'km' => $car->km(),
        ];
    }

    /**
     * @param PaginatedResult<CarCollection> $cars
     *
     * @return array{data: list<CarPayload>, meta: PaginationMeta}
     */
    public static function PaginatedToArray(PaginatedResult $cars): array
    {
        $items = array_map(static fn (Car $car) => self::CarToArray($car), $cars->items->all());

        return [
            'data' => $items,
            'meta' => PaginationMetaResource::toArray($cars),
        ];
    }
}
