<?php

declare(strict_types=1);

use App\Core\Car\Domain\Collection\CarCollection;
use App\Core\Car\Domain\Entity\Car;

beforeEach(function () {
    $this->makeCar = static fn (string $uuid, string $licensePlate): Car => Car::restore(
        carModelUuid: '33333333-3333-4333-8333-333333333333',
        licensePlate: $licensePlate,
        color: 'Red',
        isAvailable: true,
        km: 10000,
        uuid: $uuid,
    );

    $this->firstCar = ($this->makeCar)('11111111-1111-4111-8111-111111111111', 'ABC-1234');
    $this->secondCar = ($this->makeCar)('22222222-2222-4222-8222-222222222222', 'DEF-5678');
});

it('creates a collection with the given cars in order', function () {
    $collection = new CarCollection([$this->firstCar, $this->secondCar]);

    expect($collection)->toHaveCount(2)
        ->and($collection->all())->toBe([$this->firstCar, $this->secondCar]);
});

it('creates an empty collection by default', function () {
    $collection = new CarCollection();

    expect($collection->isEmpty())->toBeTrue()
        ->and($collection)->toHaveCount(0)
        ->and($collection->all())->toBe([]);
});

it('is not empty when it has cars', function () {
    $collection = new CarCollection([$this->firstCar]);

    expect($collection->isEmpty())->toBeFalse();
});

it('appends a car and returns the same collection', function () {
    $collection = new CarCollection([$this->firstCar]);

    $result = $collection->add($this->secondCar);

    expect($result)->toBe($collection)
        ->and($collection->all())->toBe([$this->firstCar, $this->secondCar]);
});

it('rejects a non-car item in the constructor', function () {
    new CarCollection([$this->firstCar, 'not a car']);
})->throws(InvalidArgumentException::class, 'A CarCollection só aceita instâncias de '.Car::class);

it('rejects a non-car item when adding', function () {
    (new CarCollection())->add(new stdClass());
})->throws(InvalidArgumentException::class, 'A CarCollection só aceita instâncias de '.Car::class);

it('iterates over the cars in order', function () {
    $collection = new CarCollection([$this->firstCar, $this->secondCar]);

    expect(iterator_to_array($collection))->toBe([$this->firstCar, $this->secondCar]);
});
