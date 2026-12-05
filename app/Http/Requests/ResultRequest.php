<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'result_description' => ['required', 'string', 'min:5', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
