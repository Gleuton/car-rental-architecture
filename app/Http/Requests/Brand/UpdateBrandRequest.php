<?php

declare(strict_types=1);

namespace App\Http\Requests\Brand;

use App\Core\Car\Application\DTOs\Brand\UpdateBrandDTO;
use App\Core\Shared\Domain\Storage\DomainFile;
use App\Core\Shared\Infra\Adapters\LaravelUploadedFileAdapter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UpdateBrandRequest extends FormRequest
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
            'name' => 'nullable|string|max:120',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function toDTO(string $brandUuid): UpdateBrandDTO
    {
        return new UpdateBrandDTO(
            uuid: $brandUuid,
            name: $this->input('name'),
            imageFile: $this->uploadedLogo(),
        );
    }

    private function uploadedLogo(): ?DomainFile
    {
        $uploadedLogo = $this->file('image');

        if (! $uploadedLogo instanceof UploadedFile) {
            return null;
        }

        return LaravelUploadedFileAdapter::adapt($uploadedLogo);
    }
}
