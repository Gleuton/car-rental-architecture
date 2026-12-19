<?php

declare(strict_types=1);

use App\Http\Requests\Car\StoreCarRequest;

it('maps every validated field to the create car dto', function () {
    $dto = StoreCarRequest::create('/api/cars', 'POST', [
        'car_model_uuid' => '22222222-2222-4222-8222-222222222222',
        'license_plate' => 'ABC-1234',
        'color' => 'Red',
        'is_available' => false,
        'km' => '10000',
    ])->toDTO();

    expect($dto->carModelUuid)->toBe('22222222-2222-4222-8222-222222222222')
        ->and($dto->licensePlate)->toBe('ABC-1234')
        ->and($dto->color)->toBe('Red')
        ->and($dto->isAvailable)->toBeFalse()
        ->and($dto->km)->toBe(10000);
});

it('creates an available car with zero km when they are not sent', function () {
    $dto = StoreCarRequest::create('/api/cars', 'POST', [
        'car_model_uuid' => '22222222-2222-4222-8222-222222222222',
        'license_plate' => 'ABC-1234',
        'color' => 'Red',
    ])->toDTO();

    expect($dto->isAvailable)->toBeTrue()
        ->and($dto->km)->toBe(0);
});

it('reads the availability sent as a form value', function (string $sentValue, bool $expectedAvailability) {
    $dto = StoreCarRequest::create('/api/cars', 'POST', [
        'car_model_uuid' => '22222222-2222-4222-8222-222222222222',
        'license_plate' => 'ABC-1234',
        'color' => 'Red',
        'is_available' => $sentValue,
    ])->toDTO();

    expect($dto->isAvailable)->toBe($expectedAvailability);
})->with([
    'one' => ['1', true],
    'zero' => ['0', false],
]);
