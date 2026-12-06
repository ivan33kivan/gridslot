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
        // Усі гонщики (без адміністратора) у сталому порядку: [0] Олександр, [1] Марія, далі випадкові
        $racers = User::where('role', 'user')->orderBy('id')->get();

        // [назва заїзду, активних заявок, скасованих заявок, скільки з активних ще на розгляді]
        // Порядок підібрано так, щоб на Марії (maria@gridslot.test) можна було показати все:
        // на повному дрифті в неї активна заявка, на вечірньому спринті скасована,
        // а на «Кар'єрі» заявки немає (контрольний приклад: 20 місць, 15 заявок, 5 вільних, після подання 4).
        // Решта активних заявок допущені. На минулий і архівний заїзди всі допущені.
        $plan = [
            ['Дрифт-тренування для новачків', 4, 0, 0], // 4 місця з 4: повністю заповнений
            ['Вечірній спринт на картодромі', 5, 1, 1],
            ['Ралі-спринт «Кар\'єр»', 15, 0, 3],        // 20 місць: контрольний приклад; остання з трьох на розгляді в Олександра
            ['Шестигодинний ендуранс', 4, 1, 1],
            ['Відкриття сезону картингу', 3, 0, 0],     // минулий заїзд
            ['Осінній дрифт-фестиваль', 3, 1, 0],       // архівний заїзд
        ];

        foreach ($plan as $index => [$title, $active, $cancelled, $pending]) {
            $item = Item::where('title', $title)->firstOrFail();

            // Зсуваємо список гонщиків, щоб заявки розподілилися між різними людьми
            $rotated = $racers->slice($index)->concat($racers->take($index))->values();

            foreach ($rotated->take($cancelled + $active) as $position => $racer) {
                $application = new Application([
                    'user_id' => $racer->id,
                    'item_id' => $item->id,
                    // Спочатку скасовані, далі активні
                    'status' => $position < $cancelled ? 'cancelled' : 'active',
                ]);

                // Останні $pending активних заявок лишаються на розгляді, решту активних допущено.
                // Скасовані гонщиками самими лишаються pending: рішення по них не приймали.
                $isActive = $position >= $cancelled;
                $isPending = $position >= $cancelled + $active - $pending;

                if ($isActive && ! $isPending) {
                    $application->admission = 'admitted';
                    $application->admission_decided_at = now()->subDay();
                }

                $application->save();
            }
        }

        // Минулі заїзди з результатами (етап 14): усі учасники допущені, результати внесе ResultSeeder.
        // [назва заїзду, номери гонщиків у списку $racers]: 0 Олександр, 1 Марія, далі випадкові
        $finished = [
            ['Літній ралі-спринт', [0, 1, 2, 3, 4, 5, 6, 7]],
            ['Літній командний ендуранс', [0, 1, 8, 9, 10, 11, 12]],
            ['Картинг-кубок 2025', [0, 1, 4, 6, 13, 14]],
        ];

        foreach ($finished as [$title, $indexes]) {
            $item = Item::where('title', $title)->firstOrFail();

            foreach ($indexes as $index) {
                $application = new Application(['user_id' => $racers[$index]->id, 'item_id' => $item->id, 'status' => 'active']);
                $application->admission = 'admitted';
                $application->admission_decided_at = $item->starts_at->copy()->subDays(2);
                $application->save();
            }
        }

        // Дві відхилені заявки з причиною. Вони скасовані (не займають місць), подати їх знову не можна.
        // Не на «Кар'єр» і не на повний дрифт, щоб там лишилося 15 і 4 активні заявки.
        $rejected = [
            ['Парний дрифт: тандем-сесії', $racers[0], 'Тандеми лише для тих, хто вже тримає занос. Спершу пройдіть дрифт-тренування для новачків.'],
            ['Нічний ралі-спринт', $racers[9], 'Не вказано штурмана, без нього на нічну ділянку не допускаємо.'],
        ];

        foreach ($rejected as [$title, $racer, $reason]) {
            $application = new Application([
                'user_id' => $racer->id,
                'item_id' => Item::where('title', $title)->firstOrFail()->id,
                'status' => 'cancelled',
            ]);
            $application->admission = 'rejected';
            $application->admission_note = $reason;
            $application->admission_decided_at = now()->subDay();
            $application->save();
        }
    }
}
