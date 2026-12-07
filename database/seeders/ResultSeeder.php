<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Result;
use App\Models\User;
use App\Support\Leaderboard;
use Illuminate\Database\Seeder;

// Результати завершених заїздів. Запускається після ApplicationSeeder: результат може мати лише допущений учасник.
class ResultSeeder extends Seeder
{
    // Відставання найкращого кола від базового часу за місцями (мс). Найшвидше коло тут у другого місця.
    private const LAP_GAPS = [180, 0, 420, 650, 530, 900, 1100, 1300];

    // Найкраще коло того, хто не фінішував (встиг проїхати кілька кіл)
    private const DNF_GAP = 2400;

    public function run(): void
    {
        // 0 Олександр, 1 Марія, далі випадкові гонщики (той самий порядок, що в ApplicationSeeder)
        $racers = User::where('role', 'user')->orderBy('id')->get();

        // [назва заїзду, порядок фінішу (номери гонщиків), базовий час кола в мс або null, якщо час не міряють]
        // Допущений учасник, якого немає в порядку фінішу, не фінішував.
        $plan = [
            ['Відкриття сезону картингу', [5, 4, 6], 48312],
            ['Осінній дрифт-фестиваль', [7, 8, 6], null],           // дрифт: суддівська оцінка, без часу кола
            ['Літній ралі-спринт', [1, 3, 0, 2, 5, 4, 7, 6], 151870], // перемагає Марія
            ['Літній командний ендуранс', [8, 0, 1, 10, 9, 11], 61540], // гонщик 12 не фінішував
            ['Картинг-кубок 2025', [0, 4, 1, 6, 14, 13], 47905],     // торішній, перемагає Олександр
        ];

        foreach ($plan as [$title, $order, $baseLap]) {
            $item = Item::where('title', $title)->firstOrFail();
            $participants = $item->admittedApplications()->pluck('user_id');

            // id гонщика => місце
            $positions = collect($order)->mapWithKeys(fn ($index, $place) => [$racers[$index]->id => $place + 1]);

            // Перевірка самих демо-даних: у фініші лише допущені учасники
            throw_unless($positions->keys()->diff($participants)->isEmpty(), "У «{$title}» у фініші є недопущений гонщик");

            foreach ($participants as $userId) {
                $position = $positions[$userId] ?? null;

                Result::create([
                    'item_id' => $item->id,
                    'user_id' => $userId,
                    'position' => $position,
                    'best_lap_ms' => $baseLap === null ? null : $baseLap + ($position ? self::LAP_GAPS[$position - 1] : self::DNF_GAP),
                ]);
            }
        }

        // Номер 1 належить лідеру рейтингу. Дати заїздів рахуються від now(), тож після Нового року
        // сезон і лідер можуть змінитися. Тому лідера не задаємо наперед, а беремо з готового рейтингу.
        Leaderboard::leader()?->update(['racing_number' => 1]);
    }
}
