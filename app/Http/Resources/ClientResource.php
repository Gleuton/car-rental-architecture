<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Client\Domain\Entity\Client;

class ClientResource
{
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
