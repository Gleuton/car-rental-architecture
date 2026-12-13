<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * @param  array<string, string|null>  $overrides
 *
 * @return array<string, string|null>
 */
function clientStorePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'John Doe',
        'cpf' => '529.982.247-25',
        'email' => 'John@Example.com',
        'phone' => '(11) 98765-4321',
        'driver_license_number' => '12345678901',
        'driver_license_expires_at' => '2030-05-20',
    ], $overrides);
}

it('can create a client', function () {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->postJson('/api/clients', clientStorePayload());

    $response->assertStatus(201)
        ->assertJsonStructure([
            'data' => ['uuid', 'name', 'cpf', 'email', 'phone', 'driverLicenseNumber', 'driverLicenseExpiresAt'],
        ])
        ->assertJsonPath('data.uuid', static fn (string $uuid): bool => Str::isUuid($uuid))
        ->assertJsonPath('data.name', 'John Doe')
        ->assertJsonPath('data.cpf', '52998224725')
        ->assertJsonPath('data.email', 'john@example.com')
        ->assertJsonPath('data.phone', '11987654321')
        ->assertJsonPath('data.driverLicenseNumber', '12345678901')
        ->assertJsonPath('data.driverLicenseExpiresAt', '2030-05-20')
        ->assertJsonMissingPath('data.id');

    $this->assertDatabaseHas('clients', [
        'uuid' => $response->json('data.uuid'),
        'name' => 'John Doe',
        'cpf' => '52998224725',
        'email' => 'john@example.com',
        'phone' => '11987654321',
        'driver_license_number' => '12345678901',
        'driver_license_expires_at' => '2030-05-20',
    ]);
});

it('can create a client without phone', function () {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->postJson('/api/clients', clientStorePayload(['phone' => null]));

    $response->assertStatus(201)
        ->assertJsonPath('data.phone', null);
});

it('returns validation error when a required field is missing', function (string $field) {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->postJson('/api/clients', clientStorePayload([$field => null]));

    $response->assertStatus(422)
        ->assertJsonValidationErrors([$field]);

    expect(Client::query()->count())->toBe(0);
})->with([
    'name',
    'cpf',
    'email',
    'driver_license_number',
    'driver_license_expires_at',
]);

it('returns validation error when the expiration is not a Y-m-d date', function (string $expiresAt) {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->postJson('/api/clients', clientStorePayload(['driver_license_expires_at' => $expiresAt]));

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['driver_license_expires_at']);
})->with([
    'brazilian format' => '20/05/2030',
    'nonexistent day' => '2030-02-30',
]);

it('returns validation error when name exceeds max length', function () {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->postJson('/api/clients', clientStorePayload(['name' => str_repeat('a', 256)]));

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('rejects invalid client data with a domain error', function (array $overrides, string $code, int $appCode) {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->postJson('/api/clients', clientStorePayload($overrides));

    $response->assertStatus(409)
        ->assertJsonPath('type', 'DOMAIN_ERROR')
        ->assertJsonPath('domain', 'client')
        ->assertJsonPath('code', $code)
        ->assertJsonPath('app_code', $appCode);

    expect(Client::query()->count())->toBe(0);
})->with([
    'invalid cpf' => [['cpf' => '529.982.247-26'], 'INVALID_CPF', 8003],
    'invalid email' => [['email' => 'john'], 'INVALID_EMAIL', 8005],
    'invalid phone' => [['phone' => '123'], 'INVALID_PHONE', 8006],
    'invalid driver license number' => [['driver_license_number' => '123'], 'INVALID_DRIVER_LICENSE_NUMBER', 8007],
]);

it('rejects a cpf that another client already has', function (string $duplicatedCpf) {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->create(['cpf' => '52998224725']);

    $response = $this->postJson('/api/clients', clientStorePayload(['cpf' => $duplicatedCpf]));

    $response->assertStatus(409)
        ->assertJsonPath('type', 'DOMAIN_ERROR')
        ->assertJsonPath('domain', 'client')
        ->assertJsonPath('code', 'CPF_ALREADY_EXISTS')
        ->assertJsonPath('app_code', 8004);

    expect(Client::query()->count())->toBe(1);
})->with([
    'same digits' => '52998224725',
    'same cpf with mask' => '529.982.247-25',
]);

it('creates multiple clients successfully', function () {
    Auth::guard('api')->login(User::factory()->create());

    $this->postJson('/api/clients', clientStorePayload(['name' => 'Client 1']));
    $this->postJson('/api/clients', clientStorePayload(['name' => 'Client 2', 'cpf' => '111.444.777-35']));

    $response = $this->getJson('/api/clients');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data');
});

it('returns 401 when creating a client without authentication', function () {
    $response = $this->postJson('/api/clients', clientStorePayload());
    $response->assertStatus(401);
});
