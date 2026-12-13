<?php

declare(strict_types=1);

namespace App\Core\Client\Application\UseCases;

use App\Core\Client\Application\DTOs\UpdateClientDTO;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\ValueObjects\ClientName;

readonly class UpdateClientUseCase
{
    public function __construct(
        private ClientRepositoryInterface $repository
    ) {}

    /**
     * @throws ClientDomainException
     */
    public function execute(UpdateClientDTO $dto): Client
    {
        $client = $this->repository->findByUuid($dto->uuid);
        $updatedClient = $client->update($this->resolveName($dto));

        return $this->repository->update($updatedClient);
    }

    /**
     * @throws ClientDomainException
     */
    private function resolveName(UpdateClientDTO $dto): ?ClientName
    {
        if ($dto->name === null) {
            return null;
        }

        return ClientName::fromString($dto->name);
    }
}
