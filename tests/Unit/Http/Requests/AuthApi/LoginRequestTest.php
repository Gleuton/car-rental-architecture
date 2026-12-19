<?php

declare(strict_types=1);

use App\Http\Requests\AuthApi\LoginRequest;

it('maps the credentials to the login dto', function () {
    $dto = LoginRequest::create('/api/login', 'POST', [
        'email' => 'john@example.com',
        'password' => 'secret123',
    ])->toDTO();

    expect($dto->email)->toBe('john@example.com')
        ->and($dto->password)->toBe('secret123');
});
