<?php

namespace App\Http\Requests;

use Closure;

// Перевірка форми редагування. Правила й повідомлення ті самі, що при створенні,
// змінюються лише дата початку і кількість місць.
class UpdateItemRequest extends StoreItemRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $item = $this->route('item'); // заїзд, який редагуємо (з адреси /admin/items/{item})

        // Якщо дату початку не чіпали, її можна зберегти навіть для заїзду, що вже минув.
        // Поле форми містить дату у вигляді 2026-12-20T10:00, тому порівнюємо в тому ж форматі.
        if ($this->input('starts_at') === $item->starts_at->format('Y-m-d\TH:i')) {
            $rules['starts_at'] = ['required', 'date'];
        }

        // Місць не може стати менше, ніж уже подано активних заявок
        $active = $item->activeApplications()->count();

        $rules['capacity'][] = function (string $attribute, mixed $value, Closure $fail) use ($active) {
            if (is_numeric($value) && $value < $active) {
                $fail("Активних заявок на цей заїзд: {$active}. Місць не може бути менше.");
            }
        };

        return $rules;
    }
}
