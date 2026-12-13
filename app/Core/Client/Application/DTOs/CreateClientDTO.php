<?php

declare(strict_types=1);

namespace App\Core\Client\Application\DTOs;

use App\Http\Requests\Client\StoreClientRequest;

readonly class CreateClientDTO
{
    private function __construct(
        public string $name,
        public string $cpf,
        public string $email,
        public ?string $phone,
        public string $driverLicenseNumber,
        public string $driverLicenseExpiresAt,
    ) {}

    public static function fromRequest(StoreClientRequest $request): self
    {
        return new self(
            name: $request->input('name'),
            cpf: $request->input('cpf'),
            email: $request->input('email'),
            phone: $request->input('phone'),
            driverLicenseNumber: $request->input('driver_license_number'),
            driverLicenseExpiresAt: $request->input('driver_license_expires_at'),
        );
    }
}
