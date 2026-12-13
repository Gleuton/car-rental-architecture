<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the clients page to an authenticated user', function () {
    $this->withoutVite();

    $response = $this->actingAs(User::factory()->create())->get('/clientes');

    $response->assertOk()
        ->assertSee('<client-component></client-component>', false)
        ->assertSee(route('web.clients.index'), false);
});

it('redirects a guest to the login page', function () {
    $this->get('/clientes')->assertRedirect(route('login'));
});
