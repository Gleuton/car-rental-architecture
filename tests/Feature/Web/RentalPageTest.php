<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the rentals page to an authenticated user', function () {
    $this->withoutVite();

    $response = $this->actingAs(User::factory()->create())->get('/locacoes');

    $response->assertOk()
        ->assertSee('<rental-component></rental-component>', false)
        ->assertSee(route('web.rentals.index'), false);
});

it('redirects a guest to the login page', function () {
    $this->get('/locacoes')->assertRedirect(route('login'));
});
