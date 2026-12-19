<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\Brand\UpdateBrandDTO;
use App\Core\Car\Application\Services\BrandLogoService;
use App\Core\Car\Application\UseCases\Brand\UpdateBrandUseCase;
use App\Core\Car\Domain\Entity\Brand;
use App\Core\Car\Domain\Errors\BrandError;
use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Core\Car\Domain\Exceptions\BrandNotFoundException;
use App\Core\Car\Domain\Repositories\BrandRepositoryInterface;
use App\Core\Car\Domain\Roles\UniqueBrandNameRole;
use App\Core\Shared\Domain\Storage\DomainFile;

beforeEach(function () {
    $this->brandUuid = '11111111-1111-4111-8111-111111111111';
    $this->repository = Mockery::mock(BrandRepositoryInterface::class);
    $this->logoService = Mockery::mock(BrandLogoService::class);
    $this->uniqueRule = Mockery::mock(UniqueBrandNameRole::class);

    $this->useCase = new UpdateBrandUseCase(
        $this->repository,
        $this->uniqueRule,
        $this->logoService
    );

    $this->existingBrand = Brand::restore('Fiat', 'brands/fiat.png', $this->brandUuid);
});

it('updates a brand with name and image successfully', function () {
    $file = new DomainFile('fiat_updated.png', 'image/png', 'logo-content');
    $dto = new UpdateBrandDTO($this->brandUuid, 'Fiat Updated', $file);

    $this->uniqueRule->shouldReceive('validate')->with('Fiat Updated')->once();

    $this->repository->shouldReceive('findByUuid')
        ->with($this->brandUuid)
        ->once()
        ->andReturn($this->existingBrand);

    $this->logoService->shouldReceive('replace')
        ->with($file, 'brands/fiat.png', 'Fiat Updated')
        ->once()
        ->andReturn('brands/fiat_updated.png');

    $updatedBrand = Brand::restore('Fiat Updated', 'brands/fiat_updated.png', $this->brandUuid);

    $this->repository->shouldReceive('update')
        ->with(Mockery::type(Brand::class))
        ->once()
        ->andReturn($updatedBrand);

    $result = $this->useCase->execute($dto);

    expect($result->name())->toBe('Fiat Updated')
        ->and($result->imagePath())->toBe('brands/fiat_updated.png');
});

it('updates a brand name only without changing image', function () {
    $dto = new UpdateBrandDTO($this->brandUuid, 'Toyota', null);

    $this->uniqueRule->shouldReceive('validate')->with('Toyota')->once();

    $this->repository->shouldReceive('findByUuid')
        ->with($this->brandUuid)
        ->once()
        ->andReturn($this->existingBrand);

    $this->logoService->shouldNotReceive('replace');

    $updatedBrand = Brand::restore('Toyota', 'brands/fiat.png', $this->brandUuid);

    $this->repository->shouldReceive('update')
        ->with(Mockery::type(Brand::class))
        ->once()
        ->andReturn($updatedBrand);

    $result = $this->useCase->execute($dto);

    expect($result->name())->toBe('Toyota')
        ->and($result->imagePath())->toBe('brands/fiat.png');
});

it('updates a brand image only without validating name uniqueness', function () {
    $file = new DomainFile('fiat_new.png', 'image/png', 'logo-content');
    $dto = new UpdateBrandDTO($this->brandUuid, null, $file);

    $this->uniqueRule->shouldNotReceive('validate');

    $this->repository->shouldReceive('findByUuid')
        ->with($this->brandUuid)
        ->once()
        ->andReturn($this->existingBrand);

    $this->logoService->shouldReceive('replace')
        ->with($file, 'brands/fiat.png', 'Fiat')
        ->once()
        ->andReturn('brands/fiat_new.png');

    $updatedBrand = Brand::restore('Fiat', 'brands/fiat_new.png', $this->brandUuid);

    $this->repository->shouldReceive('update')
        ->with(Mockery::type(Brand::class))
        ->once()
        ->andReturn($updatedBrand);

    $result = $this->useCase->execute($dto);

    expect($result->name())->toBe('Fiat')
        ->and($result->imagePath())->toBe('brands/fiat_new.png');
});

it('throws exception when updating brand with duplicate name', function () {
    $dto = new UpdateBrandDTO($this->brandUuid, 'Toyota', null);

    $this->repository->shouldReceive('findByUuid')
        ->with($this->brandUuid)
        ->once()
        ->andReturn($this->existingBrand);

    $this->uniqueRule->shouldReceive('validate')
        ->with('Toyota')
        ->once()
        ->andThrow(new BrandDomainException(BrandError::ALREADY_EXISTS));

    expect(fn () => $this->useCase->execute($dto))
        ->toThrow(BrandDomainException::class, 'Brand already exists');
});

it('propagates exception when brand is not found during update', function () {
    $dto = new UpdateBrandDTO('99999999-9999-4999-8999-999999999999', null, null);

    $this->repository->shouldReceive('findByUuid')
        ->with('99999999-9999-4999-8999-999999999999')
        ->once()
        ->andThrow(new BrandNotFoundException());

    expect(fn () => $this->useCase->execute($dto))
        ->toThrow(BrandNotFoundException::class);
});
