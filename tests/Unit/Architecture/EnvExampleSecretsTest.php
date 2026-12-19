<?php

declare(strict_types=1);

function envExampleValueOf(string $variableName): ?string
{
    $envExampleLines = file(dirname(__DIR__, 3).'/.env.example', FILE_IGNORE_NEW_LINES) ?: [];

    foreach ($envExampleLines as $line) {
        if (str_starts_with($line, $variableName.'=')) {
            return substr($line, strlen($variableName.'='));
        }
    }

    return null;
}

it('declares the secret in .env.example without a value', function (string $secretName) {
    expect(envExampleValueOf($secretName))->toBe('');
})->with([
    'application key' => 'APP_KEY',
    'jwt signing secret' => 'JWT_SECRET',
]);
