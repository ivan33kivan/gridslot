<?php

use Illuminate\Support\Facades\Route;

// Тимчасові тестові дані для етапу 2. На етапі 4 їх замінять записи з бази.
$testItems = function () {
    $karting = (object) ['name' => 'Картинг'];
    $drift = (object) ['name' => 'Дрифт'];
    $rally = (object) ['name' => 'Ралі-спринт'];
    $endurance = (object) ['name' => 'Командний ендуранс'];

    return [
        (object) [
            'id' => 1,
            'title' => 'Вечірній спринт на картодромі',
            'category' => $karting,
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
            'category' => $drift,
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
            'category' => $rally,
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
            'category' => $endurance,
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
            'category' => $karting,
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
            'category' => $drift,
            'description' => 'Вільні заїзди на освітленому майданчику для тих, хто вже впевнено тримає занос. Шини можна купити на місці.',
            'starts_at' => now()->addDays(25)->setTime(20, 0),
            'ends_at' => now()->addDays(25)->setTime(23, 30),
            'capacity' => 10,
            'free_places' => 3,
            'image_path' => null,
        ],
    ];
};

// Головна: перші три найближчі заїзди
Route::get('/', function () use ($testItems) {
    return view('home', ['items' => array_slice($testItems(), 0, 3)]);
});

// Каталог: усі заїзди та список категорій для фільтра
Route::get('/items', function () use ($testItems) {
    $categories = [
        (object) ['slug' => 'karting', 'name' => 'Картинг'],
        (object) ['slug' => 'drift', 'name' => 'Дрифт'],
        (object) ['slug' => 'rally-sprint', 'name' => 'Ралі-спринт'],
        (object) ['slug' => 'team-endurance', 'name' => 'Командний ендуранс'],
    ];

    return view('items.index', ['items' => $testItems(), 'categories' => $categories]);
});


// Детальна сторінка заїзду. Неіснуючий id дає 404.
Route::get('/items/{id}', function (int $id) use ($testItems) {
    $item = collect($testItems())->firstWhere('id', $id);

    if (! $item) {
        abort(404);
    }

    // Активні заявки = місткість мінус вільні місця (поки рахуємо з тестових даних)
    $item->active_count = $item->capacity - $item->free_places;

    return view('items.show', ['item' => $item]);
})->whereNumber('id');