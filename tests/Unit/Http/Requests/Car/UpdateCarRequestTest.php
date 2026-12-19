<?php

declare(strict_types=1);

use App\Http\Requests\Car\UpdateCarRequest;

const UPDATE_REQUEST_CAR_UUID = '11111111-1111-4111-8111-111111111111';

it('maps every sent field to the update car dto', function () {
    $dto = UpdateCarRequest::create('/api/cars/'.UPDATE_REQUEST_CAR_UUID, 'PUT', [
        'license_plate' => 'XYZ-9876',
        'color' => 'Blue',
        'is_available' => false,
    ])->toDTO(UPDATE_REQUEST_CAR_UUID);

    expect($dto->uuid)->toBe(UPDATE_REQUEST_CAR_UUID)
        ->and($dto->licensePlate)->toBe('XYZ-9876')
        ->and($dto->color)->toBe('Blue')
        ->and($dto->isAvailable)->toBeFalse();
});

it('leaves absent fields empty so the car keeps its current values', function () {
    $dto = UpdateCarRequest::create('/api/cars/'.UPDATE_REQUEST_CAR_UUID, 'PUT', [])
        ->toDTO(UPDATE_REQUEST_CAR_UUID);

    expect($dto->licensePlate)->toBeNull()
        ->and($dto->color)->toBeNull()
        ->and($dto->isAvailable)->toBeNull();
});

it('reads the availability sent as a form value', function (string $sentValue, bool $expectedAvailability) {
    $dto = UpdateCarRequest::create('/api/cars/'.UPDATE_REQUEST_CAR_UUID, 'PUT', ['is_available' => $sentValue])
        ->toDTO(UPDATE_REQUEST_CAR_UUID);

    expect($dto->isAvailable)->toBe($expectedAvailability);
})->with([
    'one' => ['1', true],
    'zero' => ['0', false],
]);
