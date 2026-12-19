<?php

declare(strict_types=1);

use App\Http\Requests\Client\StoreClientRequest;

/**
 * @return array<string, string>
 */
function storeClientPayload(): array
{
    return [
        'name' => 'John Doe',
        'cpf' => '529.982.247-25',
        'email' => 'john@example.com',
        'phone' => '11987654321',
        'driver_license_number' => '12345678901',
        'driver_license_expires_at' => '2030-05-20',
    ];
}

it('maps every validated field to the create client dto', function () {
    $dto = StoreClientRequest::create('/api/clients', 'POST', storeClientPayload())->toDTO();

    expect($dto->name)->toBe('John Doe')
        ->and($dto->cpf)->toBe('529.982.247-25')
        ->and($dto->email)->toBe('john@example.com')
        ->and($dto->phone)->toBe('11987654321')
        ->and($dto->driverLicenseNumber)->toBe('12345678901')
        ->and($dto->driverLicenseExpiresAt)->toBe('2030-05-20');
});

it('leaves the optional phone empty when it is not sent', function () {
    $payloadWithoutPhone = array_diff_key(storeClientPayload(), ['phone' => true]);

    $dto = StoreClientRequest::create('/api/clients', 'POST', $payloadWithoutPhone)->toDTO();

    expect($dto->phone)->toBeNull();
});
