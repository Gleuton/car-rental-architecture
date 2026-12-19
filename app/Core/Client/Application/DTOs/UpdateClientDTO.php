<?php

declare(strict_types=1);

namespace App\Core\Client\Application\DTOs;

readonly class UpdateClientDTO
{
    public function __construct(
        public string $uuid,
        public ?string $name,
        public ?string $cpf,
        public ?string $email,
        public ?string $phone,
        public ?string $driverLicenseNumber,
        public ?string $driverLicenseExpiresAt,
    ) {}
}
