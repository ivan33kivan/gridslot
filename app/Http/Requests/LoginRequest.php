<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Перевірка форми входу: лише що поля заповнені. Чи правильний пароль, перевіряє Auth::attempt у контролері.
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Вкажіть email.',
            'email.email' => 'Email вказано неправильно.',
            'password.required' => 'Вкажіть пароль.',
        ];
    }
}
