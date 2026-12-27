<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Car\Application\UseCases\Brand\CreateBrandUseCase;
use App\Core\Car\Application\UseCases\Brand\DeleteBrandByUuidUseCase;
use App\Core\Car\Application\UseCases\Brand\FindBrandByUuidUseCase;
use App\Core\Car\Application\UseCases\Brand\ListBrandsUseCase;
use App\Core\Car\Application\UseCases\Brand\UpdateBrandUseCase;
use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Http\Requests\Brand\IndexBrandRequest;
use App\Http\Requests\Brand\StoreBrandRequest;
use App\Http\Requests\Brand\UpdateBrandRequest;
use App\Http\Resources\BrandResource;
use Illuminate\Http\JsonResponse;

class BrandController extends Controller
{
    public function __construct(
        private readonly ListBrandsUseCase $listBrandsUseCase,
        private readonly CreateBrandUseCase $createBrandUseCase,
        private readonly FindBrandByUuidUseCase $findBrandByUuidUseCase,
        private readonly UpdateBrandUseCase $updateBrandUseCase,
        private readonly DeleteBrandByUuidUseCase $deleteBrandByUuidUseCase
    ) {}

    public function index(IndexBrandRequest $request): JsonResponse
    {
        $brands = $this->listBrandsUseCase->execute($request->toDTO());

        return response()->json(BrandResource::PaginatedToArray($brands));
    }

    /**
     * @throws BrandDomainException
     */
    public function store(StoreBrandRequest $request): JsonResponse
    {
        $brand = $this->createBrandUseCase->execute($request->toDTO());

        return response()->json(['data' => BrandResource::BrandToArray($brand)], 201);
    }

    public function show(string $brandUuid): JsonResponse
    {
        $brand = $this->findBrandByUuidUseCase->execute($brandUuid);

        return response()->json([
            'data' => BrandResource::BrandToArray($brand),
        ]);
    }

    /**
     * @throws BrandDomainException
     */
    public function update(UpdateBrandRequest $request, string $brandUuid): JsonResponse
    {
        $brand = $this->updateBrandUseCase->execute($request->toDTO($brandUuid));

        return response()->json([
            'data' => BrandResource::BrandToArray($brand),
        ]);
    }

    public function destroy(string $brandUuid): JsonResponse
    {
        $this->deleteBrandByUuidUseCase->execute($brandUuid);

        return response()->json([], 204);
    }
}
