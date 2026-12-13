<?php

declare(strict_types=1);

namespace App\Http\Requests\Rental;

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
}
