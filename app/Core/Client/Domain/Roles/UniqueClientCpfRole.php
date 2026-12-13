<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Roles;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\ValueObjects\Cpf;

readonly class UniqueClientCpfRole
{
    public function __construct(
        private ClientRepositoryInterface $repository,
    ) {}

    /**
     * @throws ClientDomainException
     */
    public function validate(Cpf $cpf, ?string $ignoredClientUuid = null): void
    {
        if ($this->repository->existsByCpf($cpf, $ignoredClientUuid)) {
            throw new ClientDomainException(ClientError::CPF_ALREADY_EXISTS);
        }
    }
}
