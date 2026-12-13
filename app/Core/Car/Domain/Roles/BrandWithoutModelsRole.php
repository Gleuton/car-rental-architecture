<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Roles;

use App\Core\Car\Domain\Errors\BrandError;
use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;

readonly class BrandWithoutModelsRole
{
    public function __construct(
        private CarModelRepositoryInterface $carModelRepository,
    ) {}

    /**
     * @throws BrandDomainException
     */
    public function validate(string $brandUuid): void
    {
        if ($this->carModelRepository->existsByBrandUuid($brandUuid)) {
            throw new BrandDomainException(BrandError::HAS_MODELS);
        }
    }
}
