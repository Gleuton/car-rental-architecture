<?php

declare(strict_types=1);

namespace App\Core\Rental\Infra\Persistence;

use App\Core\Rental\Domain\Collection\RentalCollection;
use App\Core\Rental\Domain\Entity\Rental as DomainRental;
use App\Core\Rental\Domain\Enums\RentalStatus;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Rental\Domain\Filters\RentalFilter;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\DropOff;
use App\Core\Rental\Domain\ValueObjects\PickUp;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Application\Pagination\PaginatedResult;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Core\Shared\Infra\Adapters\LaravelPaginatorAdapter;
use App\Models\Rental as EloquentRental;

class EloquentRentalRepository implements RentalRepositoryInterface
{
    public function save(DomainRental $rental): DomainRental
    {
        $model = EloquentRental::create([
            'uuid' => $rental->uuid->value,
            ...$this->toAttributes($rental),
        ]);

        return $this->toDomain($model);
    }

    public function findByUuid(string $uuid): DomainRental
    {
        return $this->toDomain($this->findModel($uuid));
    }

    public function deleteByUuid(string $uuid): void
    {
        $this->findModel($uuid)->delete();
    }

    public function update(DomainRental $rental): DomainRental
    {
        $model = $this->findModel($rental->uuid->value);

        $model->update($this->toAttributes($rental));

        return $this->toDomain($model);
    }

    /**
     * @throws RentalNotFoundException
     */
    private function findModel(string $uuid): EloquentRental
    {
        return EloquentRental::query()->where('uuid', $uuid)->first() ?? throw new RentalNotFoundException();
    }

    public function existsOverlapping(Uuid $carUuid, RentalPeriod $window, ?Uuid $ignoredRentalUuid = null): bool
    {
        return EloquentRental::query()
            ->where('car_uuid', $carUuid->value)
            ->where('status', '!=', RentalStatus::CANCELED->value)
            ->where('start_date', '<', $window->endDate())
            ->whereRaw('COALESCE(returned_at, end_date) > ?', [$window->startDate()])
            ->when($ignoredRentalUuid, fn ($query) => $query->whereKeyNot($ignoredRentalUuid?->value))
            ->exists();
    }

    /**
     * @return PaginatedResult<RentalCollection>
     */
    public function findByFilters(RentalFilter $filters): PaginatedResult
    {
        $paginator = EloquentRental::query()
            ->when($filters->startDateFrom, fn ($q) => $q->where('start_date', '>=', $filters->startDateFrom))
            ->when($filters->startDateTo, fn ($q) => $q->where('start_date', '<=', $filters->startDateTo))
            ->when($filters->endDateFrom, fn ($q) => $q->where('end_date', '>=', $filters->endDateFrom))
            ->when($filters->endDateTo, fn ($q) => $q->where('end_date', '<=', $filters->endDateTo))
            ->when($filters->status, fn ($q) => $q->where('status', $filters->status?->value))
            ->when($filters->clientUuid, fn ($q) => $q->where('client_uuid', $filters->clientUuid))
            ->when($filters->carUuid, fn ($q) => $q->where('car_uuid', $filters->carUuid))
            ->orderBy($filters->orderBy, $filters->direction)
            ->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return LaravelPaginatorAdapter::adapt(
            $paginator,
            fn (EloquentRental $model) => $this->toDomain($model),
            static fn (array $items): RentalCollection => new RentalCollection($items),
        );
    }

    private function toDomain(EloquentRental $model): DomainRental
    {
        return DomainRental::restore(
            $model->car_uuid,
            $model->client_uuid,
            Money::fromCents($model->day_price_cents),
            RentalPeriod::fromStrings(
                $model->start_date->format('Y-m-d H:i:s'),
                $model->end_date->format('Y-m-d H:i:s'),
            ),
            RentalStatus::from($model->status),
            $this->toPickUp($model),
            $this->toDropOff($model),
            $model->uuid,
        );
    }

    /**
     * @throws RentalDomainException
     */
    private function toPickUp(EloquentRental $model): ?PickUp
    {
        if ($model->picked_up_at === null || $model->initial_km === null) {
            return null;
        }

        return PickUp::at($model->initial_km, $model->picked_up_at->toDateTimeImmutable());
    }

    /**
     * @throws RentalDomainException
     */
    private function toDropOff(EloquentRental $model): ?DropOff
    {
        if ($model->returned_at === null || $model->final_km === null) {
            return null;
        }

        return DropOff::at($model->final_km, $model->returned_at->toDateTimeImmutable());
    }

    /**
     * @return array<string, int|string|null>
     */
    private function toAttributes(DomainRental $rental): array
    {
        return [
            'car_uuid' => $rental->carUuid->value,
            'client_uuid' => $rental->clientUuid->value,
            'day_price_cents' => $rental->dayPrice->cents,
            'start_date' => $rental->period->startDate(),
            'end_date' => $rental->period->endDate(),
            'status' => $rental->status->value,
            'initial_km' => $rental->pickUp?->km,
            'picked_up_at' => $rental->pickUp?->moment(),
            'final_km' => $rental->dropOff?->km,
            'returned_at' => $rental->dropOff?->moment(),
        ];
    }
}
