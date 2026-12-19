<?php

declare(strict_types=1);

use App\Http\Requests\Client\UpdateClientRequest;

const UPDATE_REQUEST_CLIENT_UUID = '77777777-7777-4777-8777-777777777777';

it('maps every sent field to the update client dto', function () {
    $request = UpdateClientRequest::create('/api/clients/'.UPDATE_REQUEST_CLIENT_UUID, 'PUT', [
        'name' => 'John Updated',
        'cpf' => '111.444.777-35',
        'email' => 'updated@example.com',
        'phone' => '11987654321',
        'driver_license_number' => '10987654321',
        'driver_license_expires_at' => '2031-01-10',
    ]);

    $dto = $request->toDTO(UPDATE_REQUEST_CLIENT_UUID);

    expect($dto->uuid)->toBe(UPDATE_REQUEST_CLIENT_UUID)
        ->and($dto->name)->toBe('John Updated')
        ->and($dto->cpf)->toBe('111.444.777-35')
        ->and($dto->email)->toBe('updated@example.com')
        ->and($dto->phone)->toBe('11987654321')
        ->and($dto->driverLicenseNumber)->toBe('10987654321')
        ->and($dto->driverLicenseExpiresAt)->toBe('2031-01-10');
});

it('leaves absent fields empty so the client keeps its current values', function () {
    $dto = UpdateClientRequest::create('/api/clients/'.UPDATE_REQUEST_CLIENT_UUID, 'PUT', [])
        ->toDTO(UPDATE_REQUEST_CLIENT_UUID);

    expect($dto->name)->toBeNull()
        ->and($dto->cpf)->toBeNull()
        ->and($dto->email)->toBeNull()
        ->and($dto->phone)->toBeNull()
        ->and($dto->driverLicenseNumber)->toBeNull()
        ->and($dto->driverLicenseExpiresAt)->toBeNull();
});
