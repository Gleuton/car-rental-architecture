<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('can update every client field', function () {
    Auth::guard('api')->login(User::factory()->create());

    $client = Client::factory()->create(['name' => 'John Doe']);

    $response = $this->putJson('/api/clients/'.$client->uuid, [
        'name' => 'John Updated',
        'cpf' => '111.444.777-35',
        'email' => 'Updated@Example.com',
        'phone' => '(11) 3456-7890',
        'driver_license_number' => '10987654321',
        'driver_license_expires_at' => '2031-01-10',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.uuid', $client->uuid)
        ->assertJsonPath('data.name', 'John Updated')
        ->assertJsonPath('data.cpf', '11144477735')
        ->assertJsonPath('data.email', 'updated@example.com')
        ->assertJsonPath('data.phone', '1134567890')
        ->assertJsonPath('data.driverLicenseNumber', '10987654321')
        ->assertJsonPath('data.driverLicenseExpiresAt', '2031-01-10')
        ->assertJsonMissingPath('data.id');

    $this->assertDatabaseHas('clients', [
        'uuid' => $client->uuid,
        'name' => 'John Updated',
        'cpf' => '11144477735',
        'email' => 'updated@example.com',
        'phone' => '1134567890',
        'driver_license_number' => '10987654321',
        'driver_license_expires_at' => '2031-01-10',
    ]);
});

it('keeps the fields that are not sent', function () {
    Auth::guard('api')->login(User::factory()->create());

    $client = Client::factory()->create();

    $response = $this->putJson('/api/clients/'.$client->uuid, ['name' => 'John Updated']);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'John Updated')
        ->assertJsonPath('data.cpf', $client->cpf)
        ->assertJsonPath('data.email', $client->email)
        ->assertJsonPath('data.phone', $client->phone)
        ->assertJsonPath('data.driverLicenseNumber', $client->driver_license_number)
        ->assertJsonPath('data.driverLicenseExpiresAt', $client->driver_license_expires_at);
});

it('rejects an invalid cpf on update with a domain error', function () {
    Auth::guard('api')->login(User::factory()->create());

    $client = Client::factory()->create();

    $response = $this->putJson('/api/clients/'.$client->uuid, ['cpf' => '529.982.247-26']);

    $response->assertStatus(409)
        ->assertJsonPath('code', 'INVALID_CPF')
        ->assertJsonPath('app_code', 8003);

    $this->assertDatabaseHas('clients', ['uuid' => $client->uuid, 'cpf' => $client->cpf]);
});

it('rejects a cpf that another client already has on update', function () {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->create(['cpf' => '52998224725']);
    $client = Client::factory()->create(['cpf' => '11144477735']);

    $response = $this->putJson('/api/clients/'.$client->uuid, ['cpf' => '529.982.247-25']);

    $response->assertStatus(409)
        ->assertJsonPath('code', 'CPF_ALREADY_EXISTS')
        ->assertJsonPath('app_code', 8004);

    $this->assertDatabaseHas('clients', ['uuid' => $client->uuid, 'cpf' => '11144477735']);
});

it('accepts sending the client own cpf on update', function () {
    Auth::guard('api')->login(User::factory()->create());
    $client = Client::factory()->create(['cpf' => '52998224725']);

    $response = $this->putJson('/api/clients/'.$client->uuid, [
        'name' => 'John Updated',
        'cpf' => '529.982.247-25',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'John Updated')
        ->assertJsonPath('data.cpf', '52998224725');
});

it('returns 404 when updating non-existent client', function () {
    Auth::guard('api')->login(User::factory()->create());

    $response = $this->putJson('/api/clients/'.(string) Str::uuid(), [
        'name' => 'John Updated',
    ]);

    assertDomainNotFound($response, 'client', 8010);
});

it('returns validation error when name exceeds max length on update', function () {
    Auth::guard('api')->login(User::factory()->create());

    $client = Client::factory()->create(['name' => 'John Doe']);

    $response = $this->putJson('/api/clients/'.$client->uuid, [
        'name' => str_repeat('a', 256),
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('returns validation error when the expiration is not a Y-m-d date on update', function () {
    Auth::guard('api')->login(User::factory()->create());

    $client = Client::factory()->create();

    $response = $this->putJson('/api/clients/'.$client->uuid, [
        'driver_license_expires_at' => '20/05/2030',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['driver_license_expires_at']);
});

it('returns 401 when updating a client without authentication', function () {
    $client = Client::factory()->create();
    $response = $this->putJson('/api/clients/'.$client->uuid, ['name' => 'Updated']);
    $response->assertStatus(401);
});
