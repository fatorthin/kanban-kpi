<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskReferenceRequest extends FormRequest
{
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
            'division_id' => ['sometimes', 'nullable', 'integer', 'exists:divisions,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'task_type' => ['sometimes', 'required', 'string', 'in:Client,Internal'],
            'default_difficulty_points' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
