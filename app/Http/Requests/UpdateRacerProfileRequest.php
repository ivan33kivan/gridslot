<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Перевірка блоку «Профіль гонщика» в налаштуваннях. Усі поля необов'язкові.
class UpdateRacerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Сторінка гонщика є лише в гонщиків, в адміністратора її немає
        return ! $this->user()->isAdmin();
    }

    // Текст для сторінки 403 замість стандартного англійського
    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('В адміністратора немає профілю гонщика.');
    }

    // Знята галочка у формі взагалі не надсилається, тому перетворюємо відсутнє поле на false
    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_age' => $this->boolean('show_age'),
            'profile_public' => $this->boolean('profile_public'),
        ]);
    }

    public function rules(): array
    {
        return [
            // Номер не може повторюватися, але власний номер зайнятим не вважається
            'racing_number' => ['nullable', 'integer', 'between:1,999', Rule::unique('users', 'racing_number')->ignore($this->user()->id)],
            'city' => ['nullable', 'string', 'max:100'],
            'vehicle' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:500'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after_or_equal:1920-01-01'],
            'show_age' => ['boolean'],
            'profile_public' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'racing_number.integer' => 'Гоночний номер має бути цілим числом.',
            'racing_number.between' => 'Гоночний номер має бути від 1 до 999.',
            'racing_number.unique' => 'Цей номер уже взяв інший гонщик. Оберіть інший.',
            'city.max' => 'Назва міста не довша за 100 символів.',
            'vehicle.max' => 'Опис автомобіля не довший за 100 символів.',
            'bio.max' => 'Розповідь про себе не довша за 500 символів.',
            'birth_date.date' => 'Дату народження вказано неправильно.',
            'birth_date.before' => 'Дата народження має бути раніше сьогоднішньої.',
            'birth_date.after_or_equal' => 'Дата народження не може бути раніше 1920 року.',
        ];
    }
}
