<?php

declare(strict_types=1);

namespace App\Core\Client\Infra\Persistence;

use App\Core\Client\Domain\Collection\ClientCollection;
use App\Core\Client\Domain\Entity\Client as DomainClient;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Client\Domain\Filters\ClientFilter;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use App\Core\Client\Domain\ValueObjects\Phone;
use App\Core\Shared\Application\Pagination\PaginatedResult;
use App\Core\Shared\Infra\Adapters\LaravelPaginatorAdapter;
use App\Models\Client as EloquentClient;
use Illuminate\Database\Eloquent\Builder;

class EloquentClientRepository implements ClientRepositoryInterface
{
    public function save(DomainClient $client): DomainClient
    {
        $model = EloquentClient::create([
            'uuid' => $client->uuid->value,
            ...$this->toAttributes($client),
        ]);

        return $this->toDomainClient($model);
    }

    /**
     * @return PaginatedResult<ClientCollection>
     */
    public function findByFilters(ClientFilter $filters): PaginatedResult
    {
        $paginator = EloquentClient::query()
            ->when(
                $filters->search,
                fn ($query) => $query->where(fn ($searchQuery) => $this->matchNameOrCpf($searchQuery, $filters))
            )
            ->orderBy($filters->orderBy, $filters->direction)
            ->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return LaravelPaginatorAdapter::adapt(
            $paginator,
            fn (EloquentClient $model) => $this->toDomainClient($model),
            static fn (array $items): ClientCollection => new ClientCollection($items)
        );
    }

    public function findByUuid(string $uuid): DomainClient
    {
        return $this->toDomainClient($this->findModel($uuid));
    }

    public function update(DomainClient $client): DomainClient
    {
        $model = $this->findModel($client->uuid->value);

        $model->update($this->toAttributes($client));

        return $this->toDomainClient($model);
    }

    public function deleteByUuid(string $uuid): void
    {
        $this->findModel($uuid)->delete();
    }

    /**
     * @throws ClientNotFoundException
     */
    private function findModel(string $uuid): EloquentClient
    {
        return EloquentClient::query()->where('uuid', $uuid)->first() ?? throw new ClientNotFoundException();
    }

    public function existsByCpf(Cpf $cpf, ?string $ignoredClientUuid = null): bool
    {
        return EloquentClient::query()
            ->where('cpf', $cpf->value)
            ->when($ignoredClientUuid, fn ($query) => $query->whereKeyNot($ignoredClientUuid))
            ->exists();
    }

    /**
     * @param  Builder<EloquentClient>  $query
     */
    private function matchNameOrCpf(Builder $query, ClientFilter $filters): void
    {
        $cpfDigits = $filters->cpfDigits();

        $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower((string) $filters->search).'%'])
            ->when($cpfDigits, fn ($cpfQuery) => $cpfQuery->orWhere('cpf', 'like', '%'.$cpfDigits.'%'));
    }

    /**
     * @throws ClientDomainException
     */
    private function toDomainClient(EloquentClient $model): DomainClient
    {
        return DomainClient::restore(
            ClientName::fromString($model->name),
            Cpf::fromString($model->cpf),
            Email::fromString($model->email),
            Phone::fromOptionalString($model->phone),
            DriverLicense::from($model->driver_license_number, $model->driver_license_expires_at),
            $model->uuid,
        );
    }

    /**
     * @return array<string, string|null>
     */
    private function toAttributes(DomainClient $client): array
    {
        return [
            'name' => $client->name->value,
            'cpf' => $client->cpf->value,
            'email' => $client->email->value,
            'phone' => $client->phone?->value,
            'driver_license_number' => $client->driverLicense->number,
            'driver_license_expires_at' => $client->driverLicense->expiresAt(),
        ];
    }
}
