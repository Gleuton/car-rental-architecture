<?php

declare(strict_types=1);

namespace App\Core\Car\Application\UseCases\Car;

use App\Core\Car\Application\DTOs\Car\CarUuidDTO;
use App\Core\Car\Domain\Entity\Car;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;

readonly class FindCarByUuidUseCase
{
    public function __construct(
        private CarRepositoryInterface $repository
    ) {}

    public function execute(CarUuidDTO $carDto): Car
    {
        return $this->repository->findByUuid($carDto->uuid);
    }
}
