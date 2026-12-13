<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Entity;

use App\Core\Client\Domain\ValueObjects\ClientName;
use App\Core\Shared\Domain\ValueObjects\Uuid;

readonly class Client
{
    private function __construct(
        public string $uuid,
        public ClientName $name,
    ) {}

    public static function new(Uuid $uuid, ClientName $name): self
    {
        return new self($uuid->value, $name);
    }

    public static function restore(ClientName $name, string $uuid): self
    {
        return new self($uuid, $name);
    }

    public function update(?ClientName $name = null): self
    {
        return new self($this->uuid, $name ?? $this->name);
    }
}
