<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Rental\Application\Locks\CarLockInterface;
use App\Core\Rental\Domain\Queries\CarAvailabilityQueryInterface;
use App\Core\Rental\Domain\Queries\CarMileageQueryInterface;
use App\Core\Rental\Domain\Queries\ClientDriverLicenseQueryInterface;
use App\Core\Rental\Domain\Queries\ClientExistsQueryInterface;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Infra\Locks\EloquentCarLock;
use App\Core\Rental\Infra\Persistence\EloquentRentalRepository;
use App\Core\Rental\Infra\Queries\EloquentCarAvailabilityQuery;
use App\Core\Rental\Infra\Queries\EloquentCarMileageQuery;
use App\Core\Rental\Infra\Queries\EloquentClientDriverLicenseQuery;
use App\Core\Rental\Infra\Queries\EloquentClientExistsQuery;
use Illuminate\Support\ServiceProvider;

class RentalServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            RentalRepositoryInterface::class,
            EloquentRentalRepository::class
        );

        $this->app->bind(CarAvailabilityQueryInterface::class, EloquentCarAvailabilityQuery::class);
        $this->app->bind(ClientExistsQueryInterface::class, EloquentClientExistsQuery::class);
        $this->app->bind(CarMileageQueryInterface::class, EloquentCarMileageQuery::class);
        $this->app->bind(ClientDriverLicenseQueryInterface::class, EloquentClientDriverLicenseQuery::class);
        $this->app->bind(CarLockInterface::class, EloquentCarLock::class);
    }
}
