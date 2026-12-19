<?php

declare(strict_types=1);

namespace App\Http\Requests\CarModel;

use App\Core\Car\Application\DTOs\CarModel\UpdateCarModelDTO;
use App\Http\Requests\Concerns\BuildsDomainFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCarModelRequest extends FormRequest
{
    use BuildsDomainFiles;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'brand_uuid' => 'nullable|uuid',
            'name' => 'nullable|min:3',
            'image' => 'nullable|file|mimes:png,jpeg,jpg',
            'doors_number' => 'nullable|integer|between:2,5',
            'seats_number' => 'nullable|integer|between:2,7',
            'airbags' => 'nullable|boolean',
            'abs' => 'nullable|boolean',
        ];
    }

    public function toDTO(string $carModelUuid): UpdateCarModelDTO
    {
        return new UpdateCarModelDTO(
            uuid: $carModelUuid,
            brandUuid: $this->input('brand_uuid'),
            name: $this->input('name'),
            image: $this->optionalDomainFile('image'),
            doorsNumber: $this->filled('doors_number') ? $this->integer('doors_number') : null,
            seatsNumber: $this->filled('seats_number') ? $this->integer('seats_number') : null,
            airbags: $this->filled('airbags') ? $this->boolean('airbags') : null,
            abs: $this->filled('abs') ? $this->boolean('abs') : null,
        );
    }
}
