<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Car\Application\Listeners\MarkCarAsRentedOnPickUp;
use App\Core\Car\Application\Listeners\MarkCarAsReturnedOnDropOff;
use App\Core\Car\Domain\Queries\CarRentalsQueryInterface;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Car\Infra\Persistence\EloquentCarModelRepository;
use App\Core\Car\Infra\Persistence\EloquentCarRepository;
use App\Core\Car\Infra\Queries\EloquentCarRentalsQuery;
use App\Core\Rental\Domain\Events\CarPickedUp;
use App\Core\Rental\Domain\Events\CarReturned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class CarServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            CarRepositoryInterface::class,
            EloquentCarRepository::class
        );

        $this->app->bind(
            CarModelRepositoryInterface::class,
            EloquentCarModelRepository::class
        );

        $this->app->bind(CarRentalsQueryInterface::class, EloquentCarRentalsQuery::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Event::listen(CarPickedUp::class, [MarkCarAsRentedOnPickUp::class, 'handle']);
        Event::listen(CarReturned::class, [MarkCarAsReturnedOnDropOff::class, 'handle']);
    }
}
