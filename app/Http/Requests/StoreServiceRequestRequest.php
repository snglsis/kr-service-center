<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer'],
            'equipment_id' => ['nullable', 'integer', 'exists:equipment,id'],
            'type' => ['required_without:equipment_id', 'nullable', 'string', 'max:100'],
            'brand' => ['required_without:equipment_id', 'nullable', 'string', 'max:100'],
            'model' => ['required_without:equipment_id', 'nullable', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'fault_description' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['nullable', 'in:low,normal,high'],
        ];
    }

    public function messages(): array
    {
        return [
            'fault_description.required' => 'Опишіть несправність.',
            'fault_description.min' => 'Опис несправності має містити щонайменше 5 символів.',
            'type.required_without' => 'Вкажіть тип пристрою або оберіть наявне обладнання.',
            'brand.required_without' => 'Вкажіть виробника або оберіть наявне обладнання.',
            'model.required_without' => 'Вкажіть модель або оберіть наявне обладнання.',
        ];
    }
}
