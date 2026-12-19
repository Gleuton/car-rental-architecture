<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\Storage\FileStorageInterface;
use App\Core\Shared\Domain\Text\SlugGeneratorInterface;
use App\Core\Shared\Infra\Clock\LaravelClock;
use App\Core\Shared\Infra\Events\LaravelDomainEventDispatcher;
use App\Core\Shared\Infra\Identity\LaravelUuidGenerator;
use App\Core\Shared\Infra\Storage\LocalStorage;
use App\Core\Shared\Infra\Text\LaravelSlugGenerator;
use App\Core\Shared\Infra\Transaction\LaravelTransactionManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            FileStorageInterface::class,
            LocalStorage::class
        );

        $this->app->bind(
            UuidGeneratorInterface::class,
            LaravelUuidGenerator::class
        );

        $this->app->bind(ClockInterface::class, LaravelClock::class);
        $this->app->bind(SlugGeneratorInterface::class, LaravelSlugGenerator::class);
        $this->app->bind(DomainEventDispatcherInterface::class, LaravelDomainEventDispatcher::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
    }
}
