<?php

declare(strict_types=1);

namespace App\Http\Requests\Brand;

use App\Core\Car\Application\DTOs\Brand\CreateBrandDTO;
use App\Core\Shared\Infra\Adapters\LaravelUploadedFileAdapter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function toDTO(): CreateBrandDTO
    {
        /** @var UploadedFile $uploadedLogo */
        $uploadedLogo = $this->file('image');

        return new CreateBrandDTO(
            name: $this->string('name')->toString(),
            image: LaravelUploadedFileAdapter::adapt($uploadedLogo),
        );
    }
}
