<?php

declare(strict_types=1);

use App\Core\Client\Application\DTOs\UpdateClientDTO;
use App\Core\Client\Application\UseCases\UpdateClientUseCase;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\UniqueClientCpfRole;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use App\Core\Client\Domain\ValueObjects\Phone;

const UPDATED_CLIENT_UUID = '22222222-2222-4222-8222-222222222222';

beforeEach(function () {
    $this->currentClient = Client::restore(
        ClientName::fromString('John Doe'),
        Cpf::fromString('529.982.247-25'),
        Email::fromString('john@example.com'),
        Phone::fromString('1134567890'),
        DriverLicense::from('12345678901', '2030-05-20'),
        UPDATED_CLIENT_UUID,
    );

    $this->repository = Mockery::mock(ClientRepositoryInterface::class);
    $this->repository->shouldReceive('findByUuid')
        ->with(UPDATED_CLIENT_UUID)
        ->andReturn($this->currentClient);

    $this->useCase = updateClientUseCase($this->repository);
});

function updateClientUseCase(ClientRepositoryInterface $repository): UpdateClientUseCase
{
    return new UpdateClientUseCase($repository, new UniqueClientCpfRole($repository));
}

/**
 * @param  array<string, string|null>  $payload
 */
function updateClientDTO(array $payload): UpdateClientDTO
{
    return new UpdateClientDTO(
        uuid: UPDATED_CLIENT_UUID,
        name: $payload['name'] ?? null,
        cpf: $payload['cpf'] ?? null,
        email: $payload['email'] ?? null,
        phone: $payload['phone'] ?? null,
        driverLicenseNumber: $payload['driver_license_number'] ?? null,
        driverLicenseExpiresAt: $payload['driver_license_expires_at'] ?? null,
    );
}

it('applies every field sent', function () {
    $this->repository->shouldReceive('existsByCpf')->andReturn(false);
    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Client $client) => $client->uuid->value === UPDATED_CLIENT_UUID
            && $client->name->value === 'John Updated'
            && $client->cpf->value === '11144477735'
            && $client->email->value === 'updated@example.com'
            && $client->phone?->value === '11987654321'
            && $client->driverLicense->number === '10987654321'
            && $client->driverLicense->expiresAt() === '2031-01-10'))
        ->andReturnArg(0);

    $this->useCase->execute(updateClientDTO([
        'name' => 'John Updated',
        'cpf' => '111.444.777-35',
        'email' => 'Updated@Example.com',
        'phone' => '(11) 98765-4321',
        'driver_license_number' => '10987654321',
        'driver_license_expires_at' => '2031-01-10',
    ]));
});

it('keeps every field that is not sent', function () {
    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Client $client) => $client->uuid->value === UPDATED_CLIENT_UUID
            && $client->name->value === 'John Doe'
            && $client->cpf->value === '52998224725'
            && $client->email->value === 'john@example.com'
            && $client->phone?->value === '1134567890'
            && $client->driverLicense->number === '12345678901'
            && $client->driverLicense->expiresAt() === '2030-05-20'))
        ->andReturnArg(0);

    $this->useCase->execute(updateClientDTO([]));
});

it('keeps a client without phone when no phone is sent', function () {
    $clientWithoutPhone = Client::restore(
        ClientName::fromString('John Doe'),
        Cpf::fromString('529.982.247-25'),
        Email::fromString('john@example.com'),
        null,
        DriverLicense::from('12345678901', '2030-05-20'),
        UPDATED_CLIENT_UUID,
    );
    $repository = Mockery::mock(ClientRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->andReturn($clientWithoutPhone);
    $repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static fn (Client $client) => $client->phone === null))
        ->andReturnArg(0);

    updateClientUseCase($repository)->execute(updateClientDTO(['name' => 'John Updated']));
});

it('does not update the client when a field is invalid', function () {
    $this->repository->shouldNotReceive('update');

    $this->useCase->execute(updateClientDTO(['email' => 'not-an-email']));
})->throws(ClientDomainException::class, ClientError::INVALID_EMAIL->message());

it('propagates exception when client is not found during update', function () {
    $repository = Mockery::mock(ClientRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->andThrow(new ClientNotFoundException());
    $repository->shouldNotReceive('update');

    updateClientUseCase($repository)->execute(updateClientDTO(['name' => 'John Updated']));
})->throws(ClientNotFoundException::class);

it('checks a changed cpf ignoring the client itself', function () {
    $this->repository->shouldReceive('existsByCpf')
        ->once()
        ->with(Mockery::on(static fn ($cpf) => $cpf->value === '11144477735'), UPDATED_CLIENT_UUID)
        ->andReturn(false);
    $this->repository->shouldReceive('update')->once()->andReturnArg(0);

    $this->useCase->execute(updateClientDTO(['cpf' => '111.444.777-35']));
});

it('does not update the client when the new cpf belongs to another client', function () {
    $this->repository->shouldReceive('existsByCpf')->andReturn(true);
    $this->repository->shouldNotReceive('update');

    $this->useCase->execute(updateClientDTO(['cpf' => '111.444.777-35']));
})->throws(ClientDomainException::class, ClientError::CPF_ALREADY_EXISTS->message());

it('does not check the cpf when it is absent or unchanged', function (array $payload) {
    $this->repository->shouldNotReceive('existsByCpf');
    $this->repository->shouldReceive('update')->once()->andReturnArg(0);

    $this->useCase->execute(updateClientDTO($payload));
})->with([
    'absent' => [['name' => 'John Updated']],
    'same cpf with mask' => [['cpf' => '529.982.247-25']],
]);
