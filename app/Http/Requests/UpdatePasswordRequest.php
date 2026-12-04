<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Перевірка форми зміни пароля. Без правильного поточного пароля новий не встановити.
class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // current_password: Laravel порівнює введене з хешем пароля того, хто увійшов
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Вкажіть поточний пароль.',
            'current_password.current_password' => 'Поточний пароль неправильний.',
            'password.required' => 'Придумайте новий пароль.',
            'password.min' => 'Пароль має містити щонайменше 8 символів.',
            'password.confirmed' => 'Паролі не збігаються.',
            'password.different' => 'Новий пароль має відрізнятися від поточного.',
        ];
    }
}
