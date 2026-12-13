<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Entity;

use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use App\Core\Client\Domain\ValueObjects\Phone;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class Client
{
    private function __construct(
        public Uuid $uuid,
        public ClientName $name,
        public Cpf $cpf,
        public Email $email,
        public ?Phone $phone,
        public DriverLicense $driverLicense,
    ) {}

    public static function new(
        Uuid $uuid,
        ClientName $name,
        Cpf $cpf,
        Email $email,
        ?Phone $phone,
        DriverLicense $driverLicense,
    ): self {
        return new self($uuid, $name, $cpf, $email, $phone, $driverLicense);
    }

    /**
     * @throws SharedDomainException
     */
    public static function restore(
        ClientName $name,
        Cpf $cpf,
        Email $email,
        ?Phone $phone,
        DriverLicense $driverLicense,
        string $uuid,
    ): self {
        return new self(Uuid::fromString($uuid), $name, $cpf, $email, $phone, $driverLicense);
    }
}
