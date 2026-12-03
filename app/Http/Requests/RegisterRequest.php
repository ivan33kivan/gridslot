<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Перевірка форми реєстрації. Поля role тут немає: роль через форму задати неможливо.
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // confirmed: поле password_confirmation має збігатися з password
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'email.unique' => 'Користувач із таким email уже зареєстрований.',

            'password.required' => 'Придумайте пароль.',
            'password.min' => 'Пароль має містити щонайменше 8 символів.',
            'password.confirmed' => 'Паролі не збігаються.',
        ];
    }
}
