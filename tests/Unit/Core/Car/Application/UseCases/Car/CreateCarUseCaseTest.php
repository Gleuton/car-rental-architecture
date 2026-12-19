<?php

declare(strict_types=1);

use App\Core\Car\Application\DTOs\Car\CreateCarDTO;
use App\Core\Car\Application\UseCases\Car\CreateCarUseCase;
use App\Core\Car\Domain\Entity\Car as DomainCar;
use App\Core\Car\Domain\Errors\CarError;
use App\Core\Car\Domain\Exceptions\CarDomainException;
use App\Core\Car\Domain\Repositories\CarRepositoryInterface;
use App\Core\Car\Domain\Roles\CarAlreadyExistsRole;
use App\Core\Car\Domain\Roles\ExistsCarModelRole;
use App\Core\Shared\Domain\Identity\UuidGeneratorInterface;
use App\Core\Shared\Domain\ValueObjects\Uuid;
use App\Models\Brand;
use App\Models\CarModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

const TEST_CREATED_CAR_UUID = '77777777-7777-4777-8777-777777777777';

function createPersistedCarModelForTests(): object
{
    $brandUuid = (string) Str::uuid();
    $carModelUuid = (string) Str::uuid();

    $brand = Brand::factory()->create([
        'uuid' => $brandUuid,
        'name' => 'Brand '.substr($brandUuid, 0, 8),
        'image' => 'brands/test.png',
    ]);

    $carModel = CarModel::factory()->create([
        'uuid' => $carModelUuid,
        'brand_uuid' => $brand->uuid,
        'name' => 'Model '.substr($carModelUuid, 0, 8),
        'image' => 'car_models/test.png',
        'doors' => 4,
        'seats' => 5,
        'airbags' => true,
        'abs' => true,
    ]);

    return (object) [
        'uuid' => $carModel->uuid,
    ];
}

beforeEach(function () {
    $this->repository = Mockery::mock(CarRepositoryInterface::class);
    $this->carAlreadyExistsRole = Mockery::mock(CarAlreadyExistsRole::class);
    $this->existsCarModelRole = Mockery::mock(ExistsCarModelRole::class);
    $this->uuidGenerator = Mockery::mock(UuidGeneratorInterface::class);

    $this->useCase = new CreateCarUseCase(
        $this->repository,
        $this->carAlreadyExistsRole,
        $this->existsCarModelRole,
        $this->uuidGenerator,
    );
});

it('creates a car successfully', function () {
    $carModel = createPersistedCarModelForTests();
    $licensePlate = 'ABC-1234';
    $color = 'Red';

    $km = 10000;

    $this->carAlreadyExistsRole
        ->shouldReceive('validate')
        ->with($licensePlate)
        ->once();

    $this->existsCarModelRole
        ->shouldReceive('validate')
        ->with($carModel->uuid)
        ->once();

    $this->uuidGenerator->shouldReceive('generate')
        ->once()
        ->andReturn(Uuid::fromString(TEST_CREATED_CAR_UUID));

    $dto = new CreateCarDTO(
        carModelUuid: $carModel->uuid,
        licensePlate: $licensePlate,
        color: $color,
        isAvailable: true,
        km: $km,
    );

    $this->repository->shouldReceive('save')
        ->once()
        ->with(
            Mockery::on(static function (DomainCar $car) use ($carModel, $licensePlate, $color, $km): bool {
                return $car->uuid->value === TEST_CREATED_CAR_UUID &&
                    $car->carModelUuid->value === $carModel->uuid &&
                    $car->licensePlate() === $licensePlate &&
                    $car->color() === $color &&
                    $car->isAvailable() === true &&
                    $car->km() === $km;
            })
        )
        ->andReturn(DomainCar::restore(
            $carModel->uuid,
            $licensePlate,
            $color,
            true,
            $km,
            TEST_CREATED_CAR_UUID,
        ));

    $result = $this->useCase->execute($dto);

    expect($result->uuid->value)->toBe(TEST_CREATED_CAR_UUID)
        ->and($result->carModelUuid->value)->toBe($carModel->uuid)
        ->and($result->licensePlate())->toBe($licensePlate)
        ->and($result->color())->toBe($color)
        ->and($result->isAvailable())->toBe(true)
        ->and($result->km())->toBe($km);
});

it('throws exception when car with license plate already exists', function () {
    $carModel = createPersistedCarModelForTests();
    $licensePlate = 'ABC-1234';

    $this->carAlreadyExistsRole
        ->shouldReceive('validate')
        ->with($licensePlate)
        ->once()
        ->andThrow(new CarDomainException(CarError::ALREADY_EXISTS));

    $this->existsCarModelRole->shouldNotReceive('validate');

    $dto = new CreateCarDTO(
        carModelUuid: $carModel->uuid,
        licensePlate: $licensePlate,
        color: 'Red',
        isAvailable: true,
        km: 10000,
    );

    $this->useCase->execute($dto);
})->throws(
    CarDomainException::class,
    'Car with this license plate already exists'
);

it('validates license plate before creating car', function () {
    $carModel = createPersistedCarModelForTests();
    $licensePlate = 'ABC-1234';

    $this->carAlreadyExistsRole
        ->shouldReceive('validate')
        ->with($licensePlate)
        ->once()
        ->andThrow(new CarDomainException(CarError::ALREADY_EXISTS));

    $this->existsCarModelRole->shouldNotReceive('validate');

    $this->repository->shouldNotReceive('save');
    $this->uuidGenerator->shouldNotReceive('generate');

    $dto = new CreateCarDTO(
        carModelUuid: $carModel->uuid,
        licensePlate: $licensePlate,
        color: 'Red',
        isAvailable: true,
        km: 10000,
    );

    $this->useCase->execute($dto);
})->throws(CarDomainException::class);
