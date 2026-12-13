<?php

declare(strict_types=1);

namespace App\Core\Client\Application\UseCases;

use App\Core\Client\Application\DTOs\ClientUuidDTO;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\ClientWithoutRentalsRole;

readonly class DeleteClientByUuidUseCase
{
    public function __construct(
        private ClientRepositoryInterface $repository,
        private ClientWithoutRentalsRole $clientWithoutRentalsRole,
    ) {}

    /**
     * @throws ClientDomainException
     */
    public function execute(ClientUuidDTO $dto): void
    {
        $this->clientWithoutRentalsRole->validate($dto->uuid);

        $this->repository->deleteByUuid($dto->uuid);
    }
}
