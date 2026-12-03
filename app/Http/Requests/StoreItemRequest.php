<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Перевірка форми створення заїзду. Якщо дані неправильні, Laravel сам поверне
// адміністратора на форму з помилками й уже введеними значеннями (old()).
class StoreItemRequest extends FormRequest
{
    // Хто взагалі може відкрити адмінку, вирішує middleware (етап 7)
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            // Тип визначається за вмістом файлу, а не за розширенням: перейменований .txt не пройде.
            // max для файлу задається в кілобайтах: 2048 КБ = 2 МБ.
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Вкажіть назву заїзду.',
            'title.min' => 'Назва занадто коротка: потрібно щонайменше 5 символів.',
            'title.max' => 'Назва занадто довга: не більше 150 символів.',

            'description.required' => 'Додайте опис заїзду.',
            'description.min' => 'Опис занадто короткий: потрібно щонайменше 20 символів.',
            'description.max' => 'Опис занадто довгий: не більше 5000 символів.',

            'category_id.required' => 'Оберіть категорію.',
            'category_id.integer' => 'Оберіть категорію зі списку.',
            'category_id.exists' => 'Такої категорії немає. Оберіть категорію зі списку.',

            'starts_at.required' => 'Вкажіть дату й час початку.',
            'starts_at.date' => 'Дата початку вказана неправильно.',
            'starts_at.after' => 'Початок заїзду має бути в майбутньому.',

            'ends_at.required' => 'Вкажіть дату й час завершення.',
            'ends_at.date' => 'Дата завершення вказана неправильно.',
            'ends_at.after' => 'Завершення має бути пізніше за початок.',

            'capacity.required' => 'Вкажіть кількість місць.',
            'capacity.integer' => 'Кількість місць має бути цілим числом.',
            'capacity.min' => 'Має бути хоча б одне місце.',
            'capacity.max' => 'Місць може бути не більше 10000.',

            'image.uploaded' => 'Фото не завантажилося. Найчастіше причина в розмірі: дозволено до 2 МБ.',
            'image.file' => 'Фото не завантажилося, спробуйте ще раз.',
            'image.mimetypes' => 'Підходять лише зображення JPEG, PNG або WebP.',
            'image.max' => 'Фото завелике: дозволено до 2 МБ.',
        ];
    }
}
