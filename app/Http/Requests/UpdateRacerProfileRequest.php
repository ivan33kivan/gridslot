<?php

namespace App\Http\Requests;

use App\Support\Leaderboard;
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

    // Чи хоче лідер рейтингу взяти номер 1. Тоді номер забирається в попереднього власника (ProfileController@updateRacer).
    public function leaderTakesNumberOne(): bool
    {
        // Рахуємо один раз за запит: рейтинг потрібен і в правилах, і в контролері
        return $this->leaderTakesOne ??= (int) $this->input('racing_number') === 1
            && (bool) Leaderboard::leader()?->is($this->user());
    }

    private ?bool $leaderTakesOne = null;

    public function rules(): array
    {
        $numberRules = [
            'nullable', 'integer', 'between:1,999',
            // Номер 1 обирає лише лідер рейтингу. Хто вже має номер 1 (колишній лідер), може його зберегти,
            // поки новий лідер не забере номер собі.
            function (string $attribute, mixed $value, \Closure $fail) {
                if ((int) $value === 1 && $this->user()->racing_number !== 1 && ! $this->leaderTakesNumberOne()) {
                    $fail('Номер 1 може обрати лише лідер рейтингу сезону.');
                }
            },
        ];

        // Номер не може повторюватися, але власний номер зайнятим не вважається.
        // Лідеру, який бере номер 1, унікальність не заважає: номер перейде до нього.
        if (! $this->leaderTakesNumberOne()) {
            $numberRules[] = Rule::unique('users', 'racing_number')->ignore($this->user()->id);
        }

        return [
            'racing_number' => $numberRules,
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
