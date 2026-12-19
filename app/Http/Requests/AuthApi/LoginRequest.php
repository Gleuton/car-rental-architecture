<?php

declare(strict_types=1);

namespace App\Http\Requests\AuthApi;

use App\Core\ApiAuth\Application\DTOs\LoginDTO;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            'email' => 'required|email',
            'password' => 'required|string',
        ];
    }

    public function toDTO(): LoginDTO
    {
        return new LoginDTO(
            email: $this->string('email')->toString(),
            password: $this->string('password')->toString(),
        );
    }
}
