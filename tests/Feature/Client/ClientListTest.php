<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

it('can list clients', function () {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->count(3)->create();

    $response = $this->getJson('/api/clients');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                '*' => ['uuid', 'name', 'cpf', 'email', 'phone', 'driverLicenseNumber', 'driverLicenseExpiresAt'],
            ],
            'meta' => [
                'current_page',
                'per_page',
                'total',
                'last_page',
            ],
        ])
        ->assertJsonCount(3, 'data');

    expect($response->json('data.0.uuid'))->not->toBeNull();
    $response->assertJsonMissingPath('data.0.id');
});

it('can filter clients by name', function () {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->create(['name' => 'John Doe']);
    Client::factory()->create(['name' => 'Jane Smith']);
    Client::factory()->create(['name' => 'John Silva']);

    $response = $this->getJson('/api/clients?search=john');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data');
});

it('can filter clients by cpf with or without mask', function (string $search) {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->create(['name' => 'John Doe', 'cpf' => '52998224725']);
    Client::factory()->create(['name' => 'Jane Smith', 'cpf' => '11144477735']);

    $response = $this->getJson('/api/clients?search='.urlencode($search));

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.cpf', '52998224725');
})->with([
    'masked prefix' => '529.982',
    'digits in the middle' => '98224',
    'full cpf with mask' => '529.982.247-25',
]);

it('does not match the cpf when the search has no digits', function () {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->create(['name' => 'John Doe', 'cpf' => '52998224725']);

    $response = $this->getJson('/api/clients?search=xyz');

    $response->assertStatus(200)
        ->assertJsonCount(0, 'data');
});

it('can paginate clients', function () {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->count(20)->create();

    $response = $this->getJson('/api/clients?per_page=10&page=1');

    $response->assertStatus(200)
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 20);
});

it('can order clients by name ascending', function () {
    Auth::guard('api')->login(User::factory()->create());
    Client::factory()->create(['name' => 'Zoe']);
    Client::factory()->create(['name' => 'Alice']);
    Client::factory()->create(['name' => 'Bob']);

    $response = $this->getJson('/api/clients?order_by=name&direction=asc');

    $response->assertStatus(200);
    $data = $response->json('data');

    expect($data[0]['name'])->toBe('Alice')
        ->and($data[1]['name'])->toBe('Bob')
        ->and($data[2]['name'])->toBe('Zoe');
});

it('returns 401 when listing clients without authentication', function () {
    $response = $this->getJson('/api/clients');
    $response->assertStatus(401);
});
