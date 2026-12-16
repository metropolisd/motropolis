<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CalculateQualityOfLifeAssignmentRequest extends FormRequest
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
            'area' => ['required', 'string', 'regex:/^\d+,\d+$/'],
            'function_id' => ['nullable', 'string'],
            'assignments' => ['present', 'array'],
            'assignments.*' => ['nullable', 'string'],
        ];
    }
}
