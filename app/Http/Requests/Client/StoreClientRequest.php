<?php

declare(strict_types=1);

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'cpf' => 'required|string|max:14',
            'email' => 'required|string|max:254',
            'phone' => 'nullable|string|max:20',
            'driver_license_number' => 'required|string|max:20',
            'driver_license_expires_at' => 'required|date_format:Y-m-d',
        ];
    }
}
