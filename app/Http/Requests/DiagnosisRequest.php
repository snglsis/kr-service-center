<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'min:5', 'max:4000'],
            'recommendation' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
