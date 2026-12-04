<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Перевірка форми «Особисті дані»: ім'я, email і аватарка
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            // Email має бути унікальним, але власний поточний email зайнятим не вважається
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'avatar' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => "Вкажіть ім'я.",
            'name.min' => "Ім'я занадто коротке: потрібно щонайменше 2 символи.",
            'name.max' => "Ім'я занадто довге: не більше 100 символів.",

            'email.required' => 'Вкажіть email.',
            'email.email' => 'Email вказано неправильно.',
            'email.max' => 'Email занадто довгий.',
            'email.unique' => 'Цей email уже використовує інший користувач.',

            'avatar.uploaded' => 'Фото не завантажилося. Найчастіше причина в розмірі: дозволено до 2 МБ.',
            'avatar.file' => 'Фото не завантажилося, спробуйте ще раз.',
            'avatar.mimetypes' => 'Підходять лише зображення JPEG, PNG або WebP.',
            'avatar.max' => 'Фото завелике: дозволено до 2 МБ.',
        ];
    }
}
