<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Api\Concerns\ResolvesClientGrades;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    use ResolvesClientGrades;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('clients', 'code')->ignore($this->route('client')),
            ],
            'grade' => ['sometimes', 'required', 'string', Rule::in($this->allowedGrades())],
        ];
    }
}
