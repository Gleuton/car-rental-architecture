<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\CarModel\CreateCarModelDTO;
use App\Core\Car\Application\UseCases\CarModel\CreateCarModelUseCase;
use App\Core\Car\Domain\Entity\CarModel as DomainCarModel;
use App\Core\Car\Domain\Errors\BrandError;
use App\Core\Car\Domain\Errors\CarModelError;
use App\Core\Car\Domain\Exceptions\BrandDomainException;
use App\Core\Car\Domain\Exceptions\CarModelDomainException;
use App\Core\Car\Domain\Repositories\CarModelRepositoryInterface;
use App\Core\Car\Domain\Roles\CarModelAlreadyExistsRole;
use App\Core\Car\Domain\Roles\ExistsBrandRole;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\Storage\DomainFile;
use App\Core\Shared\Domain\Storage\FileStorageInterface;
use App\Core\Shared\Domain\Storage\StoredFile;
use App\Core\Shared\Domain\ValueObjects\Uuid;

const TEST_CREATED_CAR_MODEL_UUID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';

beforeEach(function () {
    $this->repository = Mockery::mock(CarModelRepositoryInterface::class);
    $this->storage = Mockery::mock(FileStorageInterface::class);
    $this->existsBrand = Mockery::mock(ExistsBrandRole::class);
    $this->carModelAlreadyRole = Mockery::mock(CarModelAlreadyExistsRole::class);
    $this->uuidGenerator = Mockery::mock(UuidGeneratorInterface::class);
    $this->uuidGenerator->shouldReceive('generate')
        ->andReturn(Uuid::fromString(TEST_CREATED_CAR_MODEL_UUID))
        ->byDefault();

    $this->useCase = new CreateCarModelUseCase(
        $this->storage,
        $this->repository,
        $this->existsBrand,
        $this->carModelAlreadyRole,
        $this->uuidGenerator,
    );
});

it('creates a car model successfully', function () {
    $brandUuid = '11111111-1111-4111-8111-111111111111';
    $modelName = 'Civic';

    $this->existsBrand
        ->shouldReceive('validate')
        ->with($brandUuid)
        ->once();

    $this->carModelAlreadyRole
        ->shouldReceive('validate')
        ->with($modelName, $brandUuid)
        ->once();

    $dto = new CreateCarModelDTO(
        brandUuid: $brandUuid,
        name: $modelName,
        image: new DomainFile('civic.png', 'image/png', 'image-content'),
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
    );

    $storedFile = new StoredFile('car_models/civic_stored.png', '');

    $this->storage->shouldReceive('upload')
        ->with(
            Mockery::type(DomainFile::class),
            'car_models'
        )
        ->once()
        ->andReturn($storedFile);

    $this->repository->shouldReceive('save')
        ->once()
        ->with(
            Mockery::on(static function (DomainCarModel $carModel): bool {
                return $carModel->uuid->value === TEST_CREATED_CAR_MODEL_UUID &&
                    $carModel->brandUuid->value === '11111111-1111-4111-8111-111111111111' &&
                    $carModel->name === 'Civic' &&
                    $carModel->image === 'car_models/civic_stored.png' &&
                    $carModel->doorsNumber === 4 &&
                    $carModel->seatsNumber === 5 &&
                    $carModel->airbags === true &&
                    $carModel->abs === true;
            })
        )
        ->andReturnUsing(static fn (DomainCarModel $carModel) => $carModel);

    $result = $this->useCase->execute($dto);

    expect($result->uuid->value)->toBe(TEST_CREATED_CAR_MODEL_UUID)
        ->and($result->brandUuid->value)->toBe('11111111-1111-4111-8111-111111111111')
        ->and($result->name)->toBe('Civic')
        ->and($result->image)->toBe('car_models/civic_stored.png')
        ->and($result->doorsNumber)->toBe(4)
        ->and($result->seatsNumber)->toBe(5)
        ->and($result->airbags)->toBeTrue()
        ->and($result->abs)->toBeTrue();
});

it('creates a car model with invalid brand', function () {
    $brandUuid = '11111111-1111-4111-8111-111111111111';

    $this->existsBrand
        ->shouldReceive('validate')
        ->with($brandUuid)
        ->once()
        ->andThrow(new BrandDomainException(BrandError::NOT_FOUND));

    $this->uuidGenerator->shouldNotReceive('generate');

    $dto = new CreateCarModelDTO(
        brandUuid: $brandUuid,
        name: 'Civic',
        image: new DomainFile('civic.png', 'image/png', 'image-content'),
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
    );

    $this->useCase->execute($dto);
})->throws(BrandDomainException::class, 'Brand not found', 4005);

it('creates a car model when car model already exists', function () {
    $brandUuid = '11111111-1111-4111-8111-111111111111';
    $name = 'Civic';

    $this->existsBrand
        ->shouldReceive('validate')
        ->with($brandUuid)
        ->once();

    $this->carModelAlreadyRole
        ->shouldReceive('validate')
        ->with($name, $brandUuid)
        ->once()
        ->andThrow(new CarModelDomainException(CarModelError::ALREADY_EXISTS));

    $this->uuidGenerator->shouldNotReceive('generate');

    $dto = new CreateCarModelDTO(
        brandUuid: $brandUuid,
        name: $name,
        image: new DomainFile('civic.png', 'image/png', 'image-content'),
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
    );

    $this->useCase->execute($dto);
})->throws(
    CarModelDomainException::class,
    'Car model already exists for this brand',
    5001
);

it('creates a car model with a wrong seats number', function (int $seatsNumber) {
    $brandUuid = '11111111-1111-4111-8111-111111111111';
    $name = 'Civic';

    $this->existsBrand
        ->shouldReceive('validate')
        ->with($brandUuid)
        ->once();

    $this->carModelAlreadyRole
        ->shouldReceive('validate')
        ->with($name, $brandUuid)
        ->once();

    $dto = new CreateCarModelDTO(
        brandUuid: $brandUuid,
        name: $name,
        image: new DomainFile('civic.png', 'image/png', 'image-content'),
        doorsNumber: 4,
        seatsNumber: $seatsNumber,
        airbags: true,
        abs: true,
    );

    $storedFile = new StoredFile('car_models/civic_stored.png', '');

    $this->storage->shouldReceive('upload')
        ->with(
            Mockery::type(DomainFile::class),
            'car_models'
        )
        ->once()
        ->andReturn($storedFile);

    $this->storage->shouldReceive('delete')
        ->with(
            $storedFile->path
        )
        ->once();

    $this->useCase->execute($dto);
})->throws(
    CarModelDomainException::class,
    'Seats number must be between 2 and 7',
    5002
)->with([
    'more_than_7' => 8,
    'less_than_2' => 1,
]);

it('creates a car model with a wrong doors number', function (int $doorsNumber) {
    $brandUuid = '11111111-1111-4111-8111-111111111111';
    $name = 'Civic';

    $this->existsBrand
        ->shouldReceive('validate')
        ->with($brandUuid)
        ->once();

    $this->carModelAlreadyRole
        ->shouldReceive('validate')
        ->with($name, $brandUuid)
        ->once();

    $dto = new CreateCarModelDTO(
        brandUuid: $brandUuid,
        name: $name,
        image: new DomainFile('civic.png', 'image/png', 'image-content'),
        doorsNumber: $doorsNumber,
        seatsNumber: 7,
        airbags: true,
        abs: true,
    );

    $storedFile = new StoredFile('car_models/civic_stored.png', '');

    $this->storage->shouldReceive('upload')
        ->with(
            Mockery::type(DomainFile::class),
            'car_models'
        )
        ->once()
        ->andReturn($storedFile);

    $this->storage->shouldReceive('delete')
        ->with(
            $storedFile->path
        )
        ->once();

    $this->useCase->execute($dto);
})->throws(
    CarModelDomainException::class,
    'Doors number must be between 2 and 5',
    5003
)->with([
    'more_than_5' => 6,
    'less_than_2' => 1,
]);
