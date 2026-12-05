<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Базова форма дії: лише версія запису (контроль конкурентних змін). */
class VersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // право на об’єкт перевіряє політика в контролері
    }

    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1']];
    }
}
