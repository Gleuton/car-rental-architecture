<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\CarModel\UpdateCarModelDTO;
use App\Core\Car\Application\UseCases\CarModel\UpdateCarModelUseCase;
use App\Core\Car\Domain\Entity\CarModel as DomainCarModel;
use App\Core\Car\Domain\Errors\BrandError;
use App\Core\Car\Domain\Errors\CarModelError;
use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Core\Car\Domain\Exceptions\CarModelDomainException;
use App\Core\Car\Domain\Exceptions\CarModelNotFoundException;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;
use App\Core\Car\Domain\Roles\CarModelAlreadyExistsRole;
use App\Core\Car\Domain\Roles\ExistsBrandRole;
use App\Core\Shared\Domain\Storage\DomainFile;
use App\Core\Shared\Domain\Storage\FileStorageInterface;
use App\Core\Shared\Domain\Storage\StoredFile;

const TEST_EXISTING_CAR_MODEL_UUID = '99999999-9999-4999-8999-999999999999';

beforeEach(function () {
    $this->repository = Mockery::mock(CarModelRepositoryInterface::class);
    $this->storage = Mockery::mock(FileStorageInterface::class);
    $this->existsBrand = Mockery::mock(ExistsBrandRole::class);
    $this->carModelAlreadyRole = Mockery::mock(CarModelAlreadyExistsRole::class);

    $this->useCase = new UpdateCarModelUseCase(
        $this->storage,
        $this->repository,
        $this->existsBrand,
        $this->carModelAlreadyRole
    );

    $this->existingCarModel = DomainCarModel::restore(
        brandUuid: '11111111-1111-4111-8111-111111111111',
        name: 'Civic',
        image: 'car_models/civic.png',
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
        uuid: TEST_EXISTING_CAR_MODEL_UUID,
    );
});

function updateCarModelDTO(
    string $carModelUuid,
    ?string $brandUuid = null,
    ?string $name = null,
    ?DomainFile $image = null,
    ?int $doorsNumber = null,
    ?int $seatsNumber = null,
    ?bool $airbags = null,
    ?bool $abs = null,
): UpdateCarModelDTO {
    return new UpdateCarModelDTO($carModelUuid, $brandUuid, $name, $image, $doorsNumber, $seatsNumber, $airbags, $abs);
}

it('updates a car model with all fields successfully', function () {
    $dto = updateCarModelDTO(
        'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
        brandUuid: '22222222-2222-4222-8222-222222222222',
        name: 'Corolla',
        image: new DomainFile('corolla.png', 'image/png', 'image-content'),
        doorsNumber: 5,
        seatsNumber: 7,
        airbags: false,
        abs: false,
    );

    $this->existsBrand->shouldReceive('validate')->with('22222222-2222-4222-8222-222222222222')->once();

    $this->repository->shouldReceive('findByUuid')
        ->with('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
        ->once()
        ->andReturn($this->existingCarModel);

    $this->carModelAlreadyRole->shouldReceive('validate')
        ->with('Corolla', '22222222-2222-4222-8222-222222222222')
        ->once();

    $storedFile = new StoredFile('car_models/corolla.png', '');
    $this->storage->shouldReceive('upload')
        ->with(Mockery::type(DomainFile::class), 'car_models')
        ->once()
        ->andReturn($storedFile);

    $this->storage->shouldReceive('delete')
        ->with('car_models/civic.png')
        ->once();

    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static function (DomainCarModel $carModel): bool {
            return $carModel->brandUuid->value === '22222222-2222-4222-8222-222222222222' &&
                $carModel->name === 'Corolla' &&
                $carModel->image === 'car_models/corolla.png' &&
                $carModel->doorsNumber === 5 &&
                $carModel->seatsNumber === 7 &&
                $carModel->airbags === false &&
                $carModel->abs === false;
        }))
        ->andReturnUsing(static fn (DomainCarModel $carModel) => $carModel);

    $result = $this->useCase->execute($dto);

    expect($result->name)->toBe('Corolla')
        ->and($result->brandUuid->value)->toBe('22222222-2222-4222-8222-222222222222')
        ->and($result->image)->toBe('car_models/corolla.png')
        ->and($result->doorsNumber)->toBe(5)
        ->and($result->seatsNumber)->toBe(7)
        ->and($result->airbags)->toBeFalse()
        ->and($result->abs)->toBeFalse();
});

it('updates car model name only', function () {
    $dto = updateCarModelDTO('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', name: 'Accord');

    $this->existsBrand->shouldNotReceive('validate');

    $this->repository->shouldReceive('findByUuid')
        ->with('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
        ->once()
        ->andReturn($this->existingCarModel);

    $this->carModelAlreadyRole->shouldReceive('validate')
        ->with('Accord', '11111111-1111-4111-8111-111111111111')
        ->once();

    $this->storage->shouldNotReceive('upload');
    $this->storage->shouldNotReceive('delete');

    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static function (DomainCarModel $carModel): bool {
            return $carModel->name === 'Accord' &&
                $carModel->brandUuid->value === '11111111-1111-4111-8111-111111111111' &&
                $carModel->image === 'car_models/civic.png';
        }))
        ->andReturnUsing(static fn (DomainCarModel $carModel) => $carModel);

    $result = $this->useCase->execute($dto);

    expect($result->name)->toBe('Accord')
        ->and($result->brandUuid->value)->toBe('11111111-1111-4111-8111-111111111111')
        ->and($result->image)->toBe('car_models/civic.png');
});

it('updates car model brand only', function () {
    $dto = updateCarModelDTO('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', brandUuid: '22222222-2222-4222-8222-222222222222');

    $this->existsBrand->shouldReceive('validate')->with('22222222-2222-4222-8222-222222222222')->once();

    $this->repository->shouldReceive('findByUuid')
        ->with('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
        ->once()
        ->andReturn($this->existingCarModel);

    $this->carModelAlreadyRole->shouldNotReceive('validate');

    $this->storage->shouldNotReceive('upload');
    $this->storage->shouldNotReceive('delete');

    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static function (DomainCarModel $carModel): bool {
            return $carModel->brandUuid->value === '22222222-2222-4222-8222-222222222222' &&
                $carModel->name === 'Civic';
        }))
        ->andReturnUsing(static fn (DomainCarModel $carModel) => $carModel);

    $result = $this->useCase->execute($dto);

    expect($result->brandUuid->value)->toBe('22222222-2222-4222-8222-222222222222')
        ->and($result->name)->toBe('Civic');
});

it('updates car model image only without validating name or brand', function () {
    $dto = updateCarModelDTO('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', image: new DomainFile('civic_new.png', 'image/png', 'image-content'));

    $this->existsBrand->shouldNotReceive('validate');

    $this->repository->shouldReceive('findByUuid')
        ->with('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
        ->once()
        ->andReturn($this->existingCarModel);

    $this->carModelAlreadyRole->shouldNotReceive('validate');

    $storedFile = new StoredFile('car_models/civic_new.png', '');
    $this->storage->shouldReceive('upload')
        ->with(Mockery::type(DomainFile::class), 'car_models')
        ->once()
        ->andReturn($storedFile);

    $this->storage->shouldReceive('delete')
        ->with('car_models/civic.png')
        ->once();

    $this->repository->shouldReceive('update')
        ->once()
        ->with(Mockery::on(static function (DomainCarModel $carModel): bool {
            return $carModel->image === 'car_models/civic_new.png' &&
                $carModel->name === 'Civic';
        }))
        ->andReturnUsing(static fn (DomainCarModel $carModel) => $carModel);

    $result = $this->useCase->execute($dto);

    expect($result->image)->toBe('car_models/civic_new.png')
        ->and($result->name)->toBe('Civic');
});

it('skips name uniqueness validation when name is the same', function () {
    $dto = updateCarModelDTO('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', name: 'Civic');

    $this->existsBrand->shouldNotReceive('validate');

    $this->repository->shouldReceive('findByUuid')
        ->with('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
        ->once()
        ->andReturn($this->existingCarModel);

    $this->carModelAlreadyRole->shouldNotReceive('validate');

    $this->storage->shouldNotReceive('upload');
    $this->storage->shouldNotReceive('delete');

    $this->repository->shouldReceive('update')
        ->once()
        ->andReturnUsing(static fn (DomainCarModel $carModel) => $carModel);

    $result = $this->useCase->execute($dto);

    expect($result->name)->toBe('Civic');
});

it('throws exception when brand does not exist during update', function () {
    $dto = updateCarModelDTO('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', brandUuid: '99999999-9999-4999-8999-999999999999');

    $this->existsBrand->shouldReceive('validate')
        ->with('99999999-9999-4999-8999-999999999999')
        ->once()
        ->andThrow(new BrandDomainException(BrandError::NOT_FOUND));

    expect(fn () => $this->useCase->execute($dto))
        ->toThrow(BrandDomainException::class, 'Brand not found');
});

it('throws exception when car model name already exists for the brand', function () {
    $dto = updateCarModelDTO('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', name: 'Corolla');

    $this->repository->shouldReceive('findByUuid')
        ->with('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa')
        ->once()
        ->andReturn($this->existingCarModel);

    $this->carModelAlreadyRole->shouldReceive('validate')
        ->with('Corolla', '11111111-1111-4111-8111-111111111111')
        ->once()
        ->andThrow(new CarModelDomainException(CarModelError::ALREADY_EXISTS));

    expect(fn () => $this->useCase->execute($dto))
        ->toThrow(CarModelDomainException::class, 'Car model already exists for this brand');
});

it('propagates exception when car model is not found during update', function () {
    $dto = updateCarModelDTO('99999999-9999-4999-8999-999999999999', name: 'Corolla');

    $this->repository->shouldReceive('findByUuid')
        ->with('99999999-9999-4999-8999-999999999999')
        ->once()
        ->andThrow(new CarModelNotFoundException());

    expect(fn () => $this->useCase->execute($dto))
        ->toThrow(CarModelNotFoundException::class);
});
