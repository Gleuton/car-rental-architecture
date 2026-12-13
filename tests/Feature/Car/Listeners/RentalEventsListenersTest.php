<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Events\CarPickedUp;
use App\Core\Rental\Domain\Events\CarReturned;
use App\Core\Shared\Domain\Events\DomainEventDispatcherInterface;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('takes the car out of the yard when it is picked up', function () {
    $car = Car::factory()->available()->create(['km' => 10000]);

    app(DomainEventDispatcherInterface::class)->dispatch(new CarPickedUp($car->uuid));

    $this->assertDatabaseHas('cars', ['uuid' => $car->uuid, 'is_available' => false, 'km' => 10000]);
});

it('puts the car back in the yard with the final km when it is returned', function () {
    $car = Car::factory()->unavailable()->create(['km' => 10000]);

    app(DomainEventDispatcherInterface::class)->dispatch(new CarReturned($car->uuid, 10350));

    $this->assertDatabaseHas('cars', ['uuid' => $car->uuid, 'is_available' => true, 'km' => 10350]);
});
