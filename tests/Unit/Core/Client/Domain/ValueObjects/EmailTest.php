<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\ValueObjects\Email;

function emailOfLength(int $length): string
{
    $localPart = str_repeat('a', 64);
    $remainingLength = $length - strlen($localPart) - 1;
    $labels = [];

    while ($remainingLength > 0) {
        $labelLength = min(63, $remainingLength);
        $labels[] = str_repeat('b', $labelLength);
        $remainingLength -= $labelLength + 1;
    }

    return $localPart.'@'.implode('.', $labels);
}

it('normalizes a valid email', function (string $input, string $expected) {
    $email = Email::fromString($input);

    expect($email->value)->toBe($expected);
})->with([
    'already normalized' => ['john@example.com', 'john@example.com'],
    'uppercase letters' => ['John.Doe@Example.COM', 'john.doe@example.com'],
    'surrounded by spaces' => ['  john@example.com  ', 'john@example.com'],
    'maximum length (254)' => [emailOfLength(254), emailOfLength(254)],
]);

it('rejects an invalid email', function (string $input) {
    Email::fromString($input);
})->with([
    'empty' => '',
    'only spaces' => '   ',
    'missing at sign' => 'john.example.com',
    'missing domain' => 'john@',
    'missing local part' => '@example.com',
    'one above maximum length (255)' => emailOfLength(255),
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_EMAIL->message(),
    ClientError::INVALID_EMAIL->value,
);
