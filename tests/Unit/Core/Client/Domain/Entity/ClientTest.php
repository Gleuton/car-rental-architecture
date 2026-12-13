<?php

declare(strict_types=1);

use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use App\Core\Client\Domain\ValueObjects\Phone;
use App\Core\Shared\Domain\Errors\SharedError;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Uuid;

const TEST_CLIENT_UUID = '11111111-1111-4111-8111-111111111111';

it('can create a Client instance with the given uuid', function () {
    $name = ClientName::fromString('John Doe');
    $cpf = Cpf::fromString('529.982.247-25');
    $email = Email::fromString('john@example.com');
    $phone = Phone::fromString('(11) 98765-4321');
    $driverLicense = DriverLicense::from('12345678901', '2030-05-20');

    $client = Client::new(Uuid::fromString(TEST_CLIENT_UUID), $name, $cpf, $email, $phone, $driverLicense);

    expect($client->uuid->value)->toBe(TEST_CLIENT_UUID)
        ->and($client->name)->toBe($name)
        ->and($client->cpf)->toBe($cpf)
        ->and($client->email)->toBe($email)
        ->and($client->phone)->toBe($phone)
        ->and($client->driverLicense)->toBe($driverLicense);
});

it('can restore a Client instance with uuid and without phone', function () {
    $name = ClientName::fromString('John Doe');
    $cpf = Cpf::fromString('529.982.247-25');
    $email = Email::fromString('john@example.com');
    $driverLicense = DriverLicense::from('12345678901', '2030-05-20');

    $client = Client::restore($name, $cpf, $email, null, $driverLicense, TEST_CLIENT_UUID);

    expect($client->uuid->value)->toBe(TEST_CLIENT_UUID)
        ->and($client->name)->toBe($name)
        ->and($client->cpf)->toBe($cpf)
        ->and($client->email)->toBe($email)
        ->and($client->phone)->toBeNull()
        ->and($client->driverLicense)->toBe($driverLicense);
});

it('rejects restoring a Client with a malformed uuid', function () {
    Client::restore(
        ClientName::fromString('John Doe'),
        Cpf::fromString('529.982.247-25'),
        Email::fromString('john@example.com'),
        null,
        DriverLicense::from('12345678901', '2030-05-20'),
        'not-a-uuid',
    );
})->throws(SharedDomainException::class, SharedError::INVALID_UUID->message());
