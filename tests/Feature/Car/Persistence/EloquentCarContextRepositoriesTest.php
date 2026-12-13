<?php

declare(strict_types=1);

use App\Core\Car\Domain\Exceptions\BrandNotFoundException;
use App\Core\Car\Domain\Exceptions\CarModelNotFoundException;
use App\Core\Car\Domain\Exceptions\CarNotFoundException;
use App\Core\Car\Domain\Repositories\BrandRepositoryInterface;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const UNKNOWN_CAR_CONTEXT_UUID = '11111111-1111-4111-8111-111111111111';

it('throws a domain not found error for an unknown car', function (Closure $action) {
    $action(app(CarRepositoryInterface::class));
})->with([
    'find' => [fn (CarRepositoryInterface $repository) => $repository->findByUuid(UNKNOWN_CAR_CONTEXT_UUID)],
    'delete' => [fn (CarRepositoryInterface $repository) => $repository->deleteByUuid(UNKNOWN_CAR_CONTEXT_UUID)],
    'update' => [function (CarRepositoryInterface $repository) {
        $car = $repository->findByUuid(Car::factory()->create()->uuid);
        Car::query()->whereKey($car->uuid)->delete();
        $repository->update($car);
    }],
])->throws(CarNotFoundException::class, 'Car not found');

it('throws a domain not found error for an unknown brand', function (Closure $action) {
    $action(app(BrandRepositoryInterface::class));
})->with([
    'find' => [fn (BrandRepositoryInterface $repository) => $repository->findByUuid(UNKNOWN_CAR_CONTEXT_UUID)],
    'delete' => [fn (BrandRepositoryInterface $repository) => $repository->deleteByUuid(UNKNOWN_CAR_CONTEXT_UUID)],
    'update' => [function (BrandRepositoryInterface $repository) {
        $brand = $repository->findByUuid(Brand::factory()->create()->uuid);
        Brand::query()->whereKey($brand->uuid())->delete();
        $repository->update($brand);
    }],
])->throws(BrandNotFoundException::class, 'Brand not found');

it('throws a domain not found error for an unknown car model', function (Closure $action) {
    $action(app(CarModelRepositoryInterface::class));
})->with([
    'find' => [fn (CarModelRepositoryInterface $repository) => $repository->findByUuid(UNKNOWN_CAR_CONTEXT_UUID)],
    'delete' => [fn (CarModelRepositoryInterface $repository) => $repository->deleteByUuid(UNKNOWN_CAR_CONTEXT_UUID)],
    'update' => [function (CarModelRepositoryInterface $repository) {
        $carModel = $repository->findByUuid(CarModel::factory()->create()->uuid);
        CarModel::query()->whereKey($carModel->uuid)->delete();
        $repository->update($carModel);
    }],
])->throws(CarModelNotFoundException::class, 'Car model not found');

it('tells whether a brand has models and a model has cars', function () {
    $car = Car::factory()->create();
    $brandWithoutModels = Brand::factory()->create();
    $modelWithoutCars = CarModel::factory()->create();

    expect(app(CarModelRepositoryInterface::class)->existsByBrandUuid($car->carModel->brand_uuid))->toBeTrue()
        ->and(app(CarModelRepositoryInterface::class)->existsByBrandUuid($brandWithoutModels->uuid))->toBeFalse()
        ->and(app(CarRepositoryInterface::class)->existsByCarModelUuid($car->car_model_uuid))->toBeTrue()
        ->and(app(CarRepositoryInterface::class)->existsByCarModelUuid($modelWithoutCars->uuid))->toBeFalse();
});
