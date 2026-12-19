<?php

declare(strict_types=1);

use App\Http\Requests\CarModel\StoreCarModelRequest;
use Illuminate\Http\UploadedFile;

/**
 * @return array<string, string>
 */
function storeCarModelFields(): array
{
    return [
        'brand_uuid' => '11111111-1111-4111-8111-111111111111',
        'name' => 'Civic',
        'doors_number' => '4',
        'seats_number' => '5',
        'airbags' => '1',
        'abs' => '0',
    ];
}

it('maps every validated field and the uploaded image to the create car model dto', function () {
    $uploadedImage = UploadedFile::fake()->createWithContent('civic.png', 'image-content');
    $request = StoreCarModelRequest::create('/api/car-models', 'POST', storeCarModelFields(), [], ['image' => $uploadedImage]);

    $dto = $request->toDTO();

    expect($dto->brandUuid)->toBe('11111111-1111-4111-8111-111111111111')
        ->and($dto->name)->toBe('Civic')
        ->and($dto->image->name)->toBe('civic.png')
        ->and($dto->image->content)->toBe('image-content')
        ->and($dto->doorsNumber)->toBe(4)
        ->and($dto->seatsNumber)->toBe(5)
        ->and($dto->airbags)->toBeTrue()
        ->and($dto->abs)->toBeFalse();
});

it('reads a false sent as text as false', function () {
    $uploadedImage = UploadedFile::fake()->createWithContent('civic.png', 'image-content');
    $fields = [...storeCarModelFields(), 'airbags' => 'false'];
    $request = StoreCarModelRequest::create('/api/car-models', 'POST', $fields, [], ['image' => $uploadedImage]);

    expect($request->toDTO()->airbags)->toBeFalse();
});

it('refuses to build the dto without an uploaded image', function () {
    StoreCarModelRequest::create('/api/car-models', 'POST', storeCarModelFields())->toDTO();
})->throws(UnexpectedValueException::class, 'The image upload is missing.');
