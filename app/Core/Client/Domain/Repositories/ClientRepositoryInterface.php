<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Repositories;

use App\Core\Client\Domain\Collection\ClientCollection;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Client\Domain\Filters\ClientFilter;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Shared\Application\Pagination\PaginatedResult;

interface ClientRepositoryInterface
{
    public function save(Client $client): Client;

    /**
     * @return PaginatedResult<ClientCollection>
     */
    public function findByFilters(ClientFilter $filters): PaginatedResult;

    /**
     * @throws ClientNotFoundException
     */
    public function findByUuid(string $uuid): Client;

    /**
     * @throws ClientNotFoundException
     */
    public function update(Client $client): Client;

    /**
     * @throws ClientNotFoundException
     */
    public function deleteByUuid(string $uuid): void;

    public function existsByCpf(Cpf $cpf, ?string $ignoredClientUuid = null): bool;
}
