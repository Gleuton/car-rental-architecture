<?php

declare(strict_types=1);

use App\Core\Client\Application\DTOs\ClientUuidDTO;
use App\Core\Client\Application\UseCases\FindClientByUuidUseCase;
use App\Core\Client\Domain\Entity\Client;
use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Core\Client\Domain\ValueObjects\DriverLicense;
use App\Core\Client\Domain\ValueObjects\Email;
use Illuminate\Support\Str;

it('finds a client by UUID successfully', function () {
    $uuid = (string) Str::uuid();
    $dto = ClientUuidDTO::fromUuid($uuid);

    $repository = Mockery::mock(ClientRepositoryInterface::class);

    $expectedClient = Client::restore(
        ClientName::fromString('John Doe'),
        Cpf::fromString('529.982.247-25'),
        Email::fromString('john@example.com'),
        null,
        DriverLicense::from('12345678901', '2030-05-20'),
        $uuid,
    );
    $repository->shouldReceive('findByUuid')
        ->with($uuid)
        ->once()
        ->andReturn($expectedClient);

    $useCase = new FindClientByUuidUseCase($repository);
    $result = $useCase->execute($dto);

    expect($result)->toBe($expectedClient);
});

it('propagates exception when client is not found', function () {
    $uuid = (string) Str::uuid();
    $dto = ClientUuidDTO::fromUuid($uuid);

    $repository = Mockery::mock(ClientRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')
        ->with($uuid)
        ->once()
        ->andThrow(new ClientNotFoundException());

    $useCase = new FindClientByUuidUseCase($repository);

    expect(fn () => $useCase->execute($dto))
        ->toThrow(ClientNotFoundException::class);
});
