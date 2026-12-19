<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Client\Domain\Entity\Client;

/**
 * @phpstan-type ClientPayload array{uuid: string, name: string, cpf: string, email: string, phone: string|null, driverLicenseNumber: string, driverLicenseExpiresAt: string}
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
}
