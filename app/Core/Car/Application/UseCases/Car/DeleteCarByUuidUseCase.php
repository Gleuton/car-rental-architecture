<?php

declare(strict_types=1);

namespace App\Core\Car\Application\UseCases\Car;

use App\Core\Car\Application\DTOs\Car\CarUuidDTO;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;

readonly class DeleteCarByUuidUseCase
{
    public function __construct(
        private CarRepositoryInterface $repository
    ) {}

    public function execute(CarUuidDTO $carDto): void
    {
        $this->repository->deleteByUuid($carDto->uuid);
    }
}
