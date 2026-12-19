<?php

declare(strict_types=1);

use App\Http\Requests\Brand\UpdateBrandRequest;
use Illuminate\Http\UploadedFile;

const UPDATE_REQUEST_BRAND_UUID = '11111111-1111-4111-8111-111111111111';

it('maps the name and the uploaded logo to the update brand dto', function () {
    $uploadedLogo = UploadedFile::fake()->createWithContent('fiat.png', 'logo-content');
    $request = UpdateBrandRequest::create('/api/brands/'.UPDATE_REQUEST_BRAND_UUID, 'POST', ['name' => 'Fiat'], [], ['image' => $uploadedLogo]);

    $dto = $request->toDTO(UPDATE_REQUEST_BRAND_UUID);

    expect($dto->uuid)->toBe(UPDATE_REQUEST_BRAND_UUID)
        ->and($dto->name)->toBe('Fiat')
        ->and($dto->imageFile?->name)->toBe('fiat.png')
        ->and($dto->imageFile?->content)->toBe('logo-content');
});

it('leaves the name and the logo empty when they are not sent', function () {
    $dto = UpdateBrandRequest::create('/api/brands/'.UPDATE_REQUEST_BRAND_UUID, 'POST')
        ->toDTO(UPDATE_REQUEST_BRAND_UUID);

    expect($dto->name)->toBeNull()
        ->and($dto->imageFile)->toBeNull();
});
