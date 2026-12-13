<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\ValueObjects\Phone;

it('keeps only the digits of a valid phone', function (string $input, string $expectedDigits) {
    $phone = Phone::fromString($input);

    expect($phone->value)->toBe($expectedDigits);
})->with([
    'landline with ten digits' => ['(11) 3456-7890', '1134567890'],
    'mobile with eleven digits' => ['(11) 98765-4321', '11987654321'],
    'digits only' => ['11987654321', '11987654321'],
]);

it('rejects a phone without ten or eleven digits', function (string $input) {
    Phone::fromString($input);
})->with([
    'empty' => '',
    'nine digits' => '113456789',
    'twelve digits' => '119876543210',
    'letters only' => 'phone',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_PHONE->message(),
    ClientError::INVALID_PHONE->value,
);

it('returns no phone when the optional value is absent', function () {
    expect(Phone::fromOptionalString(null))->toBeNull();
});

it('builds a phone when the optional value is present', function () {
    expect(Phone::fromOptionalString('(11) 98765-4321')?->value)->toBe('11987654321');
});

it('rejects an invalid optional phone', function () {
    Phone::fromOptionalString('123');
})->throws(
    ClientDomainException::class,
    ClientError::INVALID_PHONE->message(),
    ClientError::INVALID_PHONE->value,
);
