<?php

declare(strict_types=1);

namespace App\Core\Client\Application\UseCases;

use App\Core\Client\Application\DTOs\UpdateClientDTO;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\UniqueClientCpfRole;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use App\Core\Client\Domain\ValueObjects\Phone;

readonly class UpdateClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $repository,
        private UniqueClientCpfRole $uniqueClientCpfRole,
    ) {}

    /**
     * @throws ClientDomainException
     */
    public function execute(UpdateClientDTO $dto): Client
    {
        $client = $this->repository->findByUuid($dto->uuid);

        $updatedClient = Client::restore(
            name: ClientName::fromString($dto->name ?? $client->name->value),
            cpf: Cpf::fromString($dto->cpf ?? $client->cpf->value),
            email: Email::fromString($dto->email ?? $client->email->value),
            phone: Phone::fromOptionalString($dto->phone ?? $client->phone?->value),
            driverLicense: $this->resolveDriverLicense($dto, $client),
            uuid: $client->uuid->value,
        );

        $this->validateChangedCpf($client, $updatedClient);

        return $this->repository->update($updatedClient);
    }

    /**
     * @throws ClientDomainException
     */
    private function validateChangedCpf(Client $currentClient, Client $updatedClient): void
    {
        if ($updatedClient->cpf->equals($currentClient->cpf)) {
            return;
        }

        $this->uniqueClientCpfRole->validate($updatedClient->cpf, $currentClient->uuid->value);
    }

    /**
     * @throws ClientDomainException
     */
    private function resolveDriverLicense(UpdateClientDTO $dto, Client $client): DriverLicense
    {
        $currentDriverLicense = $client->driverLicense;

        return DriverLicense::from(
            $dto->driverLicenseNumber ?? $currentDriverLicense->number,
            $dto->driverLicenseExpiresAt ?? $currentDriverLicense->expiresAt(),
        );
    }
}
