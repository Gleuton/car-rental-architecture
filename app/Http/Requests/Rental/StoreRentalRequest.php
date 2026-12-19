<?php

declare(strict_types=1);

namespace App\Http\Requests\Rental;

use App\Core\Rental\Application\DTOs\CreateRentalDTO;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRentalRequest extends FormRequest
{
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
            'client_uuid' => 'required|uuid',
            'car_uuid' => 'required|uuid',
            'start_date' => 'required|date_format:Y-m-d H:i:s',
            'end_date' => 'required|date_format:Y-m-d H:i:s',
            'day_price_cents' => 'required|integer|min:0',
        ];
    }

    public function toDTO(): CreateRentalDTO
    {
        return new CreateRentalDTO(
            carUuid: $this->string('car_uuid')->toString(),
            clientUuid: $this->string('client_uuid')->toString(),
            dayPriceCents: $this->integer('day_price_cents'),
            startDate: $this->string('start_date')->toString(),
            endDate: $this->string('end_date')->toString(),
        );
    }
}
