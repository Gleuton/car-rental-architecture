<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Car\Domain\Collection\CarModelCollection;
use App\Core\Car\Domain\Entity\CarModel;
use App\Core\Shared\Domain\Pagination\PaginatedResult;

/**
 * @phpstan-type CarModelPayload array{uuid: string, brandUuid: string, brandName: string|null, name: string, image: string, doorsNumber: int, seatsNumber: int, airbags: bool, abs: bool}
 *
 * @phpstan-import-type PaginationMeta from PaginationMetaResource
 */
class CarModelResource
{
    /**
     * @param PaginatedResult<CarModelCollection> $carModels
     *
     * @return array{data: list<CarModelPayload>, meta: PaginationMeta}
     */
    public static function paginateToArray(PaginatedResult $carModels): array
    {
        $items = array_map(static fn (CarModel $carModel) => self::toArray($carModel), $carModels->items->all());

        return [
            'data' => $items,
            'meta' => PaginationMetaResource::toArray($carModels),
        ];
    }

    /**
     * @return CarModelPayload
     */
    public static function toArray(CarModel $carModel): array
    {
        return [
            'uuid' => $carModel->uuid->value,
            'brandUuid' => $carModel->brandUuid->value,
            'brandName' => $carModel->brandName(),
            'name' => $carModel->name,
            'image' => $carModel->image,
            'doorsNumber' => $carModel->doorsNumber,
            'seatsNumber' => $carModel->seatsNumber,
            'airbags' => $carModel->airbags,
            'abs' => $carModel->abs,
        ];
    }
}
