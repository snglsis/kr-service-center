<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Кількість > 0 (до 9999.99), ціна ≥ 0 (до 99999.99), не більше двох знаків після коми. */
    public function rules(): array
    {
        $money = 'regex:/^\d+([.,]\d{1,2})?$/';

        return [
            'version' => ['required', 'integer', 'min:1'],
            'work_type_id' => ['required', 'integer', 'exists:work_types,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['required', $money, 'gt:0', 'max:9999.99'],
            'unit_price' => ['nullable', $money, 'min:0', 'max:99999.99'],
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['quantity', 'unit_price'] as $key) {
            if ($this->has($key) && is_string($this->input($key))) {
                $this->merge([$key => str_replace(',', '.', trim($this->input($key)))]);
            }
        }
    }

    public function messages(): array
    {
        return [
            'quantity.gt' => 'Кількість має бути більшою за нуль.',
            'quantity.regex' => 'Кількість — число не більш ніж з двома знаками після коми.',
            'unit_price.regex' => 'Ціна — невід’ємне число не більш ніж з двома знаками після коми.',
            'unit_price.min' => 'Ціна не може бути від’ємною.',
        ];
    }
}
