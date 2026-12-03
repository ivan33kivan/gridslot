<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class ApplicationSeeder extends Seeder
{
    public function run(): void
    {
        // Усі гонщики (без адміністратора) у сталому порядку
        $racers = User::where('role', 'user')->orderBy('id')->get();

        // [назва заїзду, активних заявок, скасованих заявок]
        // Порядок підібрано так, щоб на Марії (maria@gridslot.test) можна було показати все:
        // на повному дрифті в неї активна заявка, на вечірньому спринті скасована,
        // а на «Кар'єрі» заявки немає (контрольний приклад: 20 місць, 15 заявок, 5 вільних, після подання 4).
        $plan = [
            ['Дрифт-тренування для новачків', 4, 0], // 4 місця з 4: повністю заповнений
            ['Вечірній спринт на картодромі', 5, 1],
            ['Ралі-спринт «Кар\'єр»', 15, 0],        // 20 місць: контрольний приклад
            ['Шестигодинний ендуранс', 4, 1],
            ['Відкриття сезону картингу', 3, 0],     // минулий заїзд
            ['Осінній дрифт-фестиваль', 3, 1],       // архівний заїзд
        ];

        foreach ($plan as $index => [$title, $active, $cancelled]) {
            $item = Item::where('title', $title)->firstOrFail();

            // Зсуваємо список гонщиків, щоб заявки розподілилися між різними людьми
            $rotated = $racers->slice($index)->concat($racers->take($index))->values();

            foreach ($rotated->take($cancelled + $active) as $position => $racer) {
                Application::create([
                    'user_id' => $racer->id,
                    'item_id' => $item->id,
                    // Спочатку скасовані, далі активні
                    'status' => $position < $cancelled ? 'cancelled' : 'active',
                ]);
            }
        }
    }
}