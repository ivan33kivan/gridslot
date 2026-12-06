<?php

namespace App\Support;

use App\Models\Result;
use Illuminate\Support\Collection;

// Досягнення гонщика. Окремої таблиці немає: усі досягнення щоразу рахуються з його результатів.
// Щоб додати нове досягнення, достатньо дописати один рядок у масив нижче.
class Achievements
{
    // $results: результати одного гонщика разом із заїздом і категорією (with('item.category'))
    public static function for(Collection $results): Collection
    {
        $finished = $results->whereNotNull('position');

        // [назва, що потрібно (підказка для неотриманого), чи отримано]
        $list = [
            ['Перший старт', 'Візьміть участь у першому заїзді.', $results->isNotEmpty()],
            ['Перша перемога', 'Фінішуйте першим хоча б в одному заїзді.', $finished->contains('position', 1)],
            ['Подіум', 'Фінішуйте в трійці найкращих.', $finished->contains(fn ($result) => $result->position <= 3)],
            ['5 заїздів', 'Отримайте результат у п\'яти заїздах.', $results->count() >= 5],
            ['10 заїздів', 'Отримайте результат у десяти заїздах.', $results->count() >= 10],
            ['Рекорд кола', 'Проїдьте найшвидше коло заїзду.', self::hasLapRecord($results)],
            ['Універсал', 'Отримайте результати у трьох різних категоріях.', $results->pluck('item.category_id')->unique()->count() >= 3],
        ];

        return collect($list)->map(fn ($achievement) => (object) [
            'title' => $achievement[0],
            'hint' => $achievement[1],
            'earned' => $achievement[2],
        ]);
    }

    // Чи має гонщик найшвидше коло хоча б одного заїзду.
    // Для кожного заїзду гонщика беремо найменший час серед усіх учасників і порівнюємо з його часом.
    private static function hasLapRecord(Collection $results): bool
    {
        $withLap = $results->whereNotNull('best_lap_ms');

        if ($withLap->isEmpty()) {
            return false;
        }

        $fastest = Result::whereIn('item_id', $withLap->pluck('item_id'))
            ->whereNotNull('best_lap_ms')
            ->groupBy('item_id')
            ->selectRaw('item_id, MIN(best_lap_ms) as fastest')
            ->pluck('fastest', 'item_id');

        return $withLap->contains(fn ($result) => (int) $fastest[$result->item_id] === $result->best_lap_ms);
    }
}
