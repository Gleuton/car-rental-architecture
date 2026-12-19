<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Client\Domain\Collection\ClientCollection;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Shared\Domain\Pagination\PaginatedResult;

/**
 * @phpstan-type ClientPayload array{uuid: string, name: string, cpf: string, email: string, phone: string|null, driverLicenseNumber: string, driverLicenseExpiresAt: string}
 *
 * @phpstan-import-type PaginationMeta from PaginationMetaResource
 */
class ClientResource
{
    /**
     * @return ClientPayload
     */
    public static function toArray(Client $client): array
    {
        return [
            'uuid' => $client->uuid->value,
            'name' => $client->name->value,
            'cpf' => $client->cpf->value,
            'email' => $client->email->value,
            'phone' => $client->phone?->value,
            'driverLicenseNumber' => $client->driverLicense->number,
            'driverLicenseExpiresAt' => $client->driverLicense->expiresAt(),
        ];
    }

    /**
     * @param  PaginatedResult<ClientCollection>  $clients
     *
     * @return array{data: list<ClientPayload>, meta: PaginationMeta}
     */
    public static function PaginatedToArray(PaginatedResult $clients): array
    {
        $items = array_map(static fn (Client $client) => self::toArray($client), $clients->items->all());

        return [
            'data' => $items,
            'meta' => PaginationMetaResource::toArray($clients),
        ];
    }
}
