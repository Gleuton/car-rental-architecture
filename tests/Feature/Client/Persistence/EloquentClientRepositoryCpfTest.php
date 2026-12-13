<?php

declare(strict_types=1);

use App\Core\Client\Domain\Repositories\ClientRepositoryInterface;
use App\Core\Client\Domain\ValueObjects\Cpf;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->repository = app(ClientRepositoryInterface::class);
    $this->existingClient = Client::factory()->create(['cpf' => '52998224725']);
});

it('finds a client with the cpf', function () {
    expect($this->repository->existsByCpf(Cpf::fromString('529.982.247-25')))->toBeTrue();
});

it('does not find a cpf that no client has', function () {
    expect($this->repository->existsByCpf(Cpf::fromString('111.444.777-35')))->toBeFalse();
});

it('ignores the given client', function () {
    expect($this->repository->existsByCpf(Cpf::fromString('529.982.247-25'), $this->existingClient->uuid))->toBeFalse();
});

it('still finds another client with the cpf when one is ignored', function () {
    $otherClient = Client::factory()->create();

    expect($this->repository->existsByCpf(Cpf::fromString('529.982.247-25'), $otherClient->uuid))->toBeTrue();
});
