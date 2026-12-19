<?php

declare(strict_types=1);

namespace App\Http\Requests\Brand;

use App\Core\Car\Application\DTOs\Brand\UpdateBrandDTO;
use App\Http\Requests\Concerns\BuildsDomainFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBrandRequest extends FormRequest
{
    use BuildsDomainFiles;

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
            imageFile: $this->optionalDomainFile('image'),
        );
    }
}
