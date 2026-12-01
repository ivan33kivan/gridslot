<?php

namespace App\Support;

/**
 * Тимчасові тестові дані для етапів 2–3.
 * На етапі 4 їх замінять записи з бази даних, а цей клас буде видалено.
 */
class TestData
{
    public static function categories(): array
    {
        return [
            (object) ['slug' => 'karting', 'name' => 'Картинг'],
            (object) ['slug' => 'drift', 'name' => 'Дрифт'],
            (object) ['slug' => 'rally-sprint', 'name' => 'Ралі-спринт'],
            (object) ['slug' => 'team-endurance', 'name' => 'Командний ендуранс'],
        ];
    }

    public static function items(): array
    {
        $category = collect(self::categories())->keyBy('slug');

        $items = [
            (object) [
                'id' => 1,
                'title' => 'Вечірній спринт на картодромі',
                'category' => $category['karting'],
                'description' => 'Три сесії по 10 хвилин на прокатних картах. Інструктаж, шолом і хронометраж кожного кола входять у вартість.',
                'starts_at' => now()->addDays(3)->setTime(19, 0),
                'ends_at' => now()->addDays(3)->setTime(21, 0),
                'capacity' => 12,
                'free_places' => 5,
                'image_path' => null,
            ],
            (object) [
                'id' => 2,
                'title' => 'Дрифт-тренування для новачків',
                'category' => $category['drift'],
                'description' => 'Майданчик з конусами, інструктор у машині на перших заїздах. Потрібен власний задньопривідний автомобіль.',
                'starts_at' => now()->addDays(6)->setTime(10, 0),
                'ends_at' => now()->addDays(6)->setTime(16, 0),
                'capacity' => 8,
                'free_places' => 0,
                'image_path' => null,
            ],
            (object) [
                'id' => 3,
                'title' => 'Ралі-спринт «Осінній ґрунт»',
                'category' => $category['rally-sprint'],
                'description' => 'Дві ґрунтові ділянки по 4 км, старт з інтервалом в одну хвилину. Обов\'язкові шолом і пасок безпеки.',
                'starts_at' => now()->addDays(10)->setTime(9, 0),
                'ends_at' => now()->addDays(10)->setTime(17, 0),
                'capacity' => 20,
                'free_places' => 14,
                'image_path' => null,
            ],
            (object) [
                'id' => 4,
                'title' => 'Шестигодинний ендуранс',
                'category' => $category['team-endurance'],
                'description' => 'Команди по три пілоти змінюються за кермом карта кожні 40 хвилин. Заявку подає кожен пілот окремо.',
                'starts_at' => now()->addDays(14)->setTime(10, 0),
                'ends_at' => now()->addDays(14)->setTime(16, 0),
                'capacity' => 24,
                'free_places' => 9,
                'image_path' => null,
            ],
            (object) [
                'id' => 5,
                'title' => 'Картинг-кубок вихідного дня',
                'category' => $category['karting'],
                'description' => 'Кваліфікація і фінальна гонка на 15 кіл. Переможці отримують кубки, усі учасники отримують протокол із часом кіл.',
                'starts_at' => now()->addDays(20)->setTime(12, 0),
                'ends_at' => now()->addDays(20)->setTime(15, 0),
                'capacity' => 16,
                'free_places' => 16,
                'image_path' => null,
            ],
            (object) [
                'id' => 6,
                'title' => 'Нічний дрифт',
                'category' => $category['drift'],
                'description' => 'Вільні заїзди на освітленому майданчику для тих, хто вже впевнено тримає занос. Шини можна купити на місці.',
                'starts_at' => now()->addDays(25)->setTime(20, 0),
                'ends_at' => now()->addDays(25)->setTime(23, 30),
                'capacity' => 10,
                'free_places' => 3,
                'image_path' => null,
            ],
        ];

        // Активні заявки = місткість мінус вільні місця
        foreach ($items as $item) {
            $item->active_count = $item->capacity - $item->free_places;
        }

        return $items;
    }
}