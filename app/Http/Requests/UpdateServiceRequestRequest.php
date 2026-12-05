<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'fault_description' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['nullable', 'in:low,normal,high'],
        ];
    }
}
