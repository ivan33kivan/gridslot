<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Перевірка форми відхилення заявки. Причина необов'язкова, але не довша за 255 символів (розмір поля в базі).
class RejectApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // доступ уже перевірили middleware auth і admin
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.string' => 'Причина має бути текстом.',
            'reason.max' => 'Причина відхилення не може бути довшою за 255 символів.',
        ];
    }
}
