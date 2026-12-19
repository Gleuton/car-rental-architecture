<?php

declare(strict_types=1);

use App\Http\Requests\CarModel\UpdateCarModelRequest;
use Illuminate\Http\UploadedFile;

const UPDATE_REQUEST_CAR_MODEL_UUID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';

it('maps every sent field and the uploaded image to the update car model dto', function () {
    $uploadedImage = UploadedFile::fake()->createWithContent('corolla.png', 'image-content');
    $request = UpdateCarModelRequest::create('/api/car-models/'.UPDATE_REQUEST_CAR_MODEL_UUID, 'POST', [
        'brand_uuid' => '22222222-2222-4222-8222-222222222222',
        'name' => 'Corolla',
        'doors_number' => '5',
        'seats_number' => '7',
        'airbags' => '0',
        'abs' => '1',
    ], [], ['image' => $uploadedImage]);

    $dto = $request->toDTO(UPDATE_REQUEST_CAR_MODEL_UUID);

    expect($dto->uuid)->toBe(UPDATE_REQUEST_CAR_MODEL_UUID)
        ->and($dto->brandUuid)->toBe('22222222-2222-4222-8222-222222222222')
        ->and($dto->name)->toBe('Corolla')
        ->and($dto->image?->name)->toBe('corolla.png')
        ->and($dto->doorsNumber)->toBe(5)
        ->and($dto->seatsNumber)->toBe(7)
        ->and($dto->airbags)->toBeFalse()
        ->and($dto->abs)->toBeTrue();
});

it('leaves absent fields empty so the car model keeps its current values', function () {
    $dto = UpdateCarModelRequest::create('/api/car-models/'.UPDATE_REQUEST_CAR_MODEL_UUID, 'POST')
        ->toDTO(UPDATE_REQUEST_CAR_MODEL_UUID);

    expect($dto->brandUuid)->toBeNull()
        ->and($dto->name)->toBeNull()
        ->and($dto->image)->toBeNull()
        ->and($dto->doorsNumber)->toBeNull()
        ->and($dto->seatsNumber)->toBeNull()
        ->and($dto->airbags)->toBeNull()
        ->and($dto->abs)->toBeNull();
});
