<?php

declare(strict_types=1);

use App\Core\Client\Application\DTOs\CreateClientDTO;
use App\Core\Client\Application\UseCases\CreateClientUseCase;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\UniqueClientCpfRole;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;

beforeEach(function () {
    $this->generatedUuid = '11111111-1111-4111-8111-111111111111';

    $this->repository = Mockery::mock(ClientRepositoryInterface::class);
    $this->uuidGenerator = Mockery::mock(UuidGeneratorInterface::class);
    $this->uuidGenerator->shouldReceive('generate')
        ->andReturn(Uuid::fromString($this->generatedUuid));

    $this->useCase = new CreateClientUseCase(
        $this->repository,
        $this->uuidGenerator,
        new UniqueClientCpfRole($this->repository),
    );
});

/**
 * @param  array<string, string|null>  $overrides
 */
function createClientDTO(array $overrides = []): CreateClientDTO
{
    $payload = array_merge([
        'name' => 'John Doe',
        'cpf' => '529.982.247-25',
        'email' => 'John@Example.com',
        'phone' => '(11) 98765-4321',
        'driver_license_number' => '12345678901',
        'driver_license_expires_at' => '2030-05-20',
    ], $overrides);

    return new CreateClientDTO(
        name: $payload['name'],
        cpf: $payload['cpf'],
        email: $payload['email'],
        phone: $payload['phone'] ?? null,
        driverLicenseNumber: $payload['driver_license_number'],
        driverLicenseExpiresAt: $payload['driver_license_expires_at'],
    );
}

it('creates a client with a generated uuid and normalized data', function () {
    $this->repository->shouldReceive('existsByCpf')->andReturn(false);
    $this->repository->shouldReceive('save')
        ->once()
        ->with(Mockery::on(fn (Client $client) => $client->uuid->value === $this->generatedUuid
            && $client->name->value === 'John Doe'
            && $client->cpf->value === '52998224725'
            && $client->email->value === 'john@example.com'
            && $client->phone?->value === '11987654321'
            && $client->driverLicense->number === '12345678901'
            && $client->driverLicense->expiresAt() === '2030-05-20'))
        ->andReturnArg(0);

    $result = $this->useCase->execute(createClientDTO());

    expect($result->uuid->value)->toBe($this->generatedUuid);
});

it('creates a client without phone', function () {
    $this->repository->shouldReceive('existsByCpf')->andReturn(false);
    $this->repository->shouldReceive('save')
        ->once()
        ->with(Mockery::on(static fn (Client $client) => $client->phone === null))
        ->andReturnArg(0);

    $this->useCase->execute(createClientDTO(['phone' => null]));
});

it('does not save the client when a field is invalid', function (array $overrides, ClientError $expectedError) {
    $this->repository->shouldNotReceive('save');

    expect(fn () => $this->useCase->execute(createClientDTO($overrides)))
        ->toThrow(ClientDomainException::class, $expectedError->message());
})->with([
    'blank name' => [['name' => ' '], ClientError::INVALID_NAME],
    'invalid cpf' => [['cpf' => '529.982.247-26'], ClientError::INVALID_CPF],
    'invalid email' => [['email' => 'john'], ClientError::INVALID_EMAIL],
    'invalid phone' => [['phone' => '123'], ClientError::INVALID_PHONE],
    'invalid driver license number' => [['driver_license_number' => '123'], ClientError::INVALID_DRIVER_LICENSE_NUMBER],
    'invalid driver license expiration' => [['driver_license_expires_at' => '2030-02-30'], ClientError::INVALID_DRIVER_LICENSE_EXPIRATION],
]);

it('checks the cpf among every client on creation', function () {
    $this->repository->shouldReceive('existsByCpf')
        ->once()
        ->with(Mockery::on(static fn ($cpf) => $cpf->value === '52998224725'), null)
        ->andReturn(false);
    $this->repository->shouldReceive('save')->once()->andReturnArg(0);

    $this->useCase->execute(createClientDTO());
});

it('does not save the client when the cpf already exists', function () {
    $this->repository->shouldReceive('existsByCpf')->andReturn(true);
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createClientDTO());
})->throws(ClientDomainException::class, ClientError::CPF_ALREADY_EXISTS->message());

it('does not check the cpf when the data is invalid', function () {
    $this->repository->shouldNotReceive('existsByCpf');
    $this->repository->shouldNotReceive('save');

    $this->useCase->execute(createClientDTO(['email' => 'john']));
})->throws(ClientDomainException::class, ClientError::INVALID_EMAIL->message());
