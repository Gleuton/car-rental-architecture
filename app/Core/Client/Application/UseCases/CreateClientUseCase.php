<?php

declare(strict_types=1);

namespace App\Core\Client\Application\UseCases;

use App\Core\Client\Application\DTOs\CreateClientDTO;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\UniqueClientCpfRole;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use App\Core\Client\Domain\ValueObjects\Phone;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;

readonly class CreateClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $repository,
        private UuidGeneratorInterface $uuidGenerator,
        private UniqueClientCpfRole $uniqueClientCpfRole,
    ) {}

    /**
     * @throws ClientDomainException
     */
    public function execute(CreateClientDTO $dto): Client
    {
        $client = Client::new(
            $this->uuidGenerator->generate(),
            ClientName::fromString($dto->name),
            Cpf::fromString($dto->cpf),
            Email::fromString($dto->email),
            Phone::fromOptionalString($dto->phone),
            DriverLicense::from($dto->driverLicenseNumber, $dto->driverLicenseExpiresAt),
        );

        $this->uniqueClientCpfRole->validate($client->cpf);

        return $this->repository->save($client);
    }
}
