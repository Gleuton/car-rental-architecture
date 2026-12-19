<?php

declare(strict_types=1);

namespace App\Http\Requests\Client;

use App\Core\Client\Application\DTOs\FilterClientDTO;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexClientRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:255'],
            'order_by' => ['nullable', 'in:name,created_at'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'order_by' => $this->order_by ?? 'name',
            'direction' => $this->direction ?? 'asc',
            'per_page' => $this->per_page ?? 15,
        ]);
    }

    public function toDTO(): FilterClientDTO
    {
        return new FilterClientDTO(
            search: $this->input('search'),
            orderBy: $this->string('order_by')->toString(),
            direction: $this->string('direction')->toString(),
            perPage: $this->integer('per_page'),
            page: $this->integer('page', 1),
        );
    }
}
