<?php

declare(strict_types=1);

namespace App\Http\Requests\Rental;

use App\Core\Rental\Application\DTOs\ReturnCarDTO;
use Illuminate\Foundation\Http\FormRequest;

class ReturnCarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'final_km' => 'required|integer|min:0',
        ];
    }

    public function toDTO(string $rentalUuid): ReturnCarDTO
    {
        return new ReturnCarDTO($rentalUuid, $this->integer('final_km'));
    }
}
