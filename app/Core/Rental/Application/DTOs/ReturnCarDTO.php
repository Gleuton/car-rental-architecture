<?php

declare(strict_types=1);

namespace App\Core\Rental\Application\DTOs;

use App\Http\Requests\Rental\ReturnCarRequest;

readonly class ReturnCarDTO
{
    public function __construct(
        public string $uuid,
        public int $finalKm,
    ) {}

    public static function fromRequest(string $uuid, ReturnCarRequest $request): self
    {
        return new self($uuid, $request->integer('final_km'));
    }
}
