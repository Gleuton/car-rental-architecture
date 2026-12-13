<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\Roles\UniqueClientCpfRole;
use App\Core\Client\Domain\ValueObjects\Cpf;

beforeEach(function () {
    $this->cpf = Cpf::fromString('529.982.247-25');
    $this->repository = Mockery::mock(ClientRepositoryInterface::class);
    $this->role = new UniqueClientCpfRole($this->repository);
});

it('accepts a cpf that no other client has', function () {
    $this->repository->shouldReceive('existsByCpf')
        ->with($this->cpf, null)
        ->once()
        ->andReturn(false);

    $this->role->validate($this->cpf);

    expect(true)->toBeTrue();
});

it('rejects a cpf that another client already has', function () {
    $this->repository->shouldReceive('existsByCpf')
        ->with($this->cpf, null)
        ->once()
        ->andReturn(true);

    $this->role->validate($this->cpf);
})->throws(
    ClientDomainException::class,
    ClientError::CPF_ALREADY_EXISTS->message(),
    ClientError::CPF_ALREADY_EXISTS->value,
);

it('passes the client to ignore to the repository', function () {
    $ignoredClientUuid = '22222222-2222-4222-8222-222222222222';
    $this->repository->shouldReceive('existsByCpf')
        ->with($this->cpf, $ignoredClientUuid)
        ->once()
        ->andReturn(false);

    $this->role->validate($this->cpf, $ignoredClientUuid);

    expect(true)->toBeTrue();
});
