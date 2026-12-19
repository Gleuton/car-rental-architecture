<?php

declare(strict_types=1);

namespace App\Http\Requests\CarModel;

use App\Core\Car\Application\DTOs\CarModel\CreateCarModelDTO;
use App\Http\Requests\Concerns\BuildsDomainFiles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCarModelRequest extends FormRequest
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
            'brand_uuid' => 'required|uuid',
            'name' => 'required|min:3',
            'image' => 'required|file|mimes:png,jpeg,jpg',
            'doors_number' => 'required|integer|between:2,5',
            'seats_number' => 'required|integer|between:2,7',
            'airbags' => 'required|boolean',
            'abs' => 'required|boolean',
        ];
    }

    public function toDTO(): CreateCarModelDTO
    {
        return new CreateCarModelDTO(
            brandUuid: $this->string('brand_uuid')->toString(),
            name: $this->string('name')->toString(),
            image: $this->requiredDomainFile('image'),
            doorsNumber: $this->integer('doors_number'),
            seatsNumber: $this->integer('seats_number'),
            airbags: $this->boolean('airbags'),
            abs: $this->boolean('abs'),
        );
    }
}
