<?php

declare(strict_types=1);

namespace App\Http\Requests\Client;

use App\Core\Client\Application\DTOs\UpdateClientDTO;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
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
            'name' => 'nullable|string|max:255',
            'cpf' => 'nullable|string|max:14',
            'email' => 'nullable|string|max:254',
            'phone' => 'nullable|string|max:20',
            'driver_license_number' => 'nullable|string|max:20',
            'driver_license_expires_at' => 'nullable|date_format:Y-m-d',
        ];
    }

    public function toDTO(string $clientUuid): UpdateClientDTO
    {
        return new UpdateClientDTO(
            uuid: $clientUuid,
            name: $this->input('name'),
            cpf: $this->input('cpf'),
            email: $this->input('email'),
            phone: $this->input('phone'),
            driverLicenseNumber: $this->input('driver_license_number'),
            driverLicenseExpiresAt: $this->input('driver_license_expires_at'),
        );
    }
}
