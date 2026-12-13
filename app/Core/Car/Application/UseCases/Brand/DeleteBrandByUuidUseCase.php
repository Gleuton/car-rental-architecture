<?php

declare(strict_types=1);

namespace App\Core\Car\Application\UseCases\Brand;

use App\Core\Car\Application\Services\BrandLogoService;
use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Core\Car\Domain\Repositories\BrandRepositoryInterface;
use App\Core\Car\Domain\Roles\BrandWithoutModelsRole;

readonly class DeleteBrandByUuidUseCase
{
    public function __construct(
        private BrandRepositoryInterface $repository,
        private BrandLogoService $logoService,
        private BrandWithoutModelsRole $brandWithoutModelsRole,
    ) {}

    /**
     * @throws BrandDomainException
     */
    public function execute(string $uuid): void
    {
        $brand = $this->repository->findByUuid($uuid);
        $this->brandWithoutModelsRole->validate($uuid);

        $this->logoService->delete($brand->imagePath());

        $this->repository->deleteByUuid($uuid);
    }
}
