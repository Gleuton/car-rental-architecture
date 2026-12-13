<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Mockery\Matcher\Closure;
use Tests\TestCase;

pest()->extend(TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something() {}

/**
 * Authenticate the current feature test with a JWT bearer token.
 */
function authenticateApi(?User $user = null): string
{
    $user ??= User::factory()->create();

    $token = Auth::guard('api')->login($user);

    test()->withToken((string) $token);

    return $token;
}

function assertDomainNotFound(TestResponse $response, string $domain, int $appCode): void
{
    $response->assertNotFound()
        ->assertJsonPath('type', 'NOT_FOUND')
        ->assertJsonPath('domain', $domain)
        ->assertJsonPath('code', 'NOT_FOUND')
        ->assertJsonPath('app_code', $appCode);
}

function sameUuid(string $expectedUuid): Closure
{
    return Mockery::on(static fn (mixed $actualUuid): bool => $actualUuid instanceof Uuid && $actualUuid->value === $expectedUuid);
}
