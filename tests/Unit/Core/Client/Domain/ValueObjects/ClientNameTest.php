<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\ValueObjects\ClientName;

it('accepts a name within the length limit', function (string $value) {
    $name = ClientName::fromString($value);

    expect($name->value)->toBe($value);
})->with([
    'single character' => 'J',
    'common name' => 'John Doe',
    'maximum length (255)' => str_repeat('a', 255),
    'multibyte at maximum length (255)' => str_repeat('é', 255),
]);

it('rejects an empty name', function (string $value) {
    ClientName::fromString($value);
})->with([
    'empty' => '',
    'only spaces' => '   ',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_NAME->message(),
    ClientError::INVALID_NAME->value,
);

it('rejects a name longer than 255 characters', function (string $value) {
    ClientName::fromString($value);
})->with([
    'one above maximum (256)' => str_repeat('a', 256),
    'multibyte above maximum (256)' => str_repeat('é', 256),
])->throws(
    ClientDomainException::class,
    ClientError::NAME_TOO_LONG->message(),
    ClientError::NAME_TOO_LONG->value,
);

it('exposes error metadata on an invalid name', function () {
    try {
        ClientName::fromString('');
    } catch (ClientDomainException $exception) {
        expect($exception->domain)->toBe('client')
            ->and($exception->errorCode)->toBe('INVALID_NAME')
            ->and($exception->appCode)->toBe(8001);

        return;
    }

    $this->fail('Expected ClientDomainException was not thrown.');
});
