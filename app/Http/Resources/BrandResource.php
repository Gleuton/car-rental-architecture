<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Car\Domain\Collection\BrandCollection;
use App\Core\Car\Domain\Entity\Brand;
use App\Core\Shared\Domain\Pagination\PaginatedResult;

/**
 * @phpstan-type BrandPayload array{uuid: string, name: string, image: string}
 *
 * @phpstan-import-type PaginationMeta from PaginationMetaResource
 */
class BrandResource
{
    /**
     * @return BrandPayload
     */
    public static function BrandToArray(Brand $brand): array
    {
        return [
            'uuid' => $brand->uuid(),
            'name' => $brand->name(),
            'image' => $brand->imagePath(),
        ];
    }

    /**
     * @param PaginatedResult<BrandCollection> $brands
     *
     * @return array{data: list<BrandPayload>, meta: PaginationMeta}
     */
    public static function PaginatedToArray(PaginatedResult $brands): array
    {
        $items = array_map(static fn (Brand $brand) => self::BrandToArray($brand), $brands->items->all());

        return [
            'data' => $items,
            'meta' => PaginationMetaResource::toArray($brands),
        ];
    }
}
