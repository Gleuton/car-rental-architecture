<?php

declare(strict_types=1);

use App\Http\Requests\Brand\StoreBrandRequest;
use Illuminate\Http\UploadedFile;

it('maps the name and the uploaded logo to the create brand dto', function () {
    $uploadedLogo = UploadedFile::fake()->createWithContent('fiat.png', 'logo-content');
    $request = StoreBrandRequest::create('/api/brands', 'POST', ['name' => 'Fiat'], [], ['image' => $uploadedLogo]);

    $dto = $request->toDTO();

    expect($dto->name)->toBe('Fiat')
        ->and($dto->image->name)->toBe('fiat.png')
        ->and($dto->image->mimeType)->toBe('image/png')
        ->and($dto->image->content)->toBe('logo-content');
});

it('refuses to build the dto without an uploaded logo', function () {
    StoreBrandRequest::create('/api/brands', 'POST', ['name' => 'Fiat'])->toDTO();
})->throws(UnexpectedValueException::class, 'The image upload is missing.');
