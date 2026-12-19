<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function attemptLogin(string $email, string $ipAddress = '10.0.0.1'): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ipAddress])
        ->postJson('/api/login', ['email' => $email, 'password' => 'wrong-password']);
}

function attemptRefresh(string $ipAddress = '10.0.0.1'): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ipAddress])
        ->postJson('/api/refresh');
}

function repeatAttempt(int $times, Closure $attempt): void
{
    array_map(static fn () => $attempt(), range(1, $times));
}

beforeEach(function () {
    User::factory()->create(['email' => 'john@example.com', 'password' => 'password']);
});

it('accepts the fifth failed login attempt within a minute', function () {
    repeatAttempt(4, static fn () => attemptLogin('john@example.com'));

    attemptLogin('john@example.com')->assertUnauthorized();
});

it('blocks the sixth login attempt within a minute', function () {
    repeatAttempt(5, static fn () => attemptLogin('john@example.com'));

    attemptLogin('john@example.com')->assertTooManyRequests();
});

it('blocks the sixth login attempt even with a different email letter case', function () {
    repeatAttempt(5, static fn () => attemptLogin('john@example.com'));

    attemptLogin('JOHN@example.com')->assertTooManyRequests();
});

it('does not block login for another email after one email reaches the limit', function () {
    repeatAttempt(5, static fn () => attemptLogin('john@example.com'));

    attemptLogin('mary@example.com')->assertUnauthorized();
});

it('does not block login from another ip address after one ip reaches the limit', function () {
    repeatAttempt(5, static fn () => attemptLogin('john@example.com'));

    attemptLogin('john@example.com', '10.0.0.2')->assertUnauthorized();
});

it('allows login again after the one minute window', function () {
    repeatAttempt(5, static fn () => attemptLogin('john@example.com'));

    $this->travel(61)->seconds();

    attemptLogin('john@example.com')->assertUnauthorized();
});

it('accepts the tenth refresh attempt within a minute', function () {
    repeatAttempt(9, static fn () => attemptRefresh());

    attemptRefresh()->assertUnauthorized();
});

it('blocks the eleventh refresh attempt within a minute', function () {
    repeatAttempt(10, static fn () => attemptRefresh());

    attemptRefresh()->assertTooManyRequests();
});

it('does not block refresh from another ip address after one ip reaches the limit', function () {
    repeatAttempt(10, static fn () => attemptRefresh());

    attemptRefresh('10.0.0.2')->assertUnauthorized();
});
