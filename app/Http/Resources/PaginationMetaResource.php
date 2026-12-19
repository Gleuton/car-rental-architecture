<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Shared\Application\Pagination\PaginatedResult;

/**
 * @phpstan-type PaginationMeta array{current_page: int, per_page: int, total: int, last_page: int}
 */
final class PaginationMetaResource
{
    /**
     * @param  PaginatedResult<mixed>  $paginatedResult
     *
     * @return PaginationMeta
     */
    public static function toArray(PaginatedResult $paginatedResult): array
    {
        return [
            'current_page' => $paginatedResult->page,
            'per_page' => $paginatedResult->perPage,
            'total' => $paginatedResult->total,
            'last_page' => $paginatedResult->lastPage,
        ];
    }
}
