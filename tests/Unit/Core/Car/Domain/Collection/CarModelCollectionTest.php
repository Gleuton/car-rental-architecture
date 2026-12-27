<?php

declare(strict_types=1);

use App\Core\Car\Domain\Collection\CarModelCollection;
use App\Core\Car\Domain\Entity\CarModel;

beforeEach(function () {
    $this->makeCarModel = static fn (string $uuid, string $name): CarModel => CarModel::restore(
        brandUuid: '33333333-3333-4333-8333-333333333333',
        name: $name,
        image: 'car-model.png',
        doorsNumber: 4,
        seatsNumber: 5,
        airbags: true,
        abs: true,
        uuid: $uuid,
    );

    $this->firstCarModel = ($this->makeCarModel)('11111111-1111-4111-8111-111111111111', 'Civic');
    $this->secondCarModel = ($this->makeCarModel)('22222222-2222-4222-8222-222222222222', 'Corolla');
});

it('creates a collection with the given car models in order', function () {
    $collection = new CarModelCollection([$this->firstCarModel, $this->secondCarModel]);

    expect($collection)->toHaveCount(2)
        ->and($collection->all())->toBe([$this->firstCarModel, $this->secondCarModel]);
});

it('creates an empty collection by default', function () {
    $collection = new CarModelCollection();

    expect($collection->isEmpty())->toBeTrue()
        ->and($collection)->toHaveCount(0)
        ->and($collection->all())->toBe([]);
});

it('is not empty when it has car models', function () {
    $collection = new CarModelCollection([$this->firstCarModel]);

    expect($collection->isEmpty())->toBeFalse();
});

it('appends a car model and returns the same collection', function () {
    $collection = new CarModelCollection([$this->firstCarModel]);

    $result = $collection->add($this->secondCarModel);

    expect($result)->toBe($collection)
        ->and($collection->all())->toBe([$this->firstCarModel, $this->secondCarModel]);
});

it('rejects a non-car-model item in the constructor', function () {
    new CarModelCollection([$this->firstCarModel, 'not a car model']);
})->throws(InvalidArgumentException::class, 'A CarModelCollection só aceita instâncias de '.CarModel::class);

it('rejects a non-car-model item when adding', function () {
    (new CarModelCollection())->add(new stdClass());
})->throws(InvalidArgumentException::class, 'A CarModelCollection só aceita instâncias de '.CarModel::class);

it('iterates over the car models in order', function () {
    $collection = new CarModelCollection([$this->firstCarModel, $this->secondCarModel]);

    expect(iterator_to_array($collection))->toBe([$this->firstCarModel, $this->secondCarModel]);
});
