<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Api\Concerns\ResolvesClientGrades;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('clients', 'code')],
            'grade' => ['required', 'string', Rule::in($this->allowedGrades())],
        ];
    }
}
