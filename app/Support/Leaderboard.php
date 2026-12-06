<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Result;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Рейтинг гонщиків: загальний залік, список сезонів і рекорди кіл.
// Очки в базі не зберігаються (їх дає місце, див. Result::POINTS), тому залік рахуємо в PHP через колекції.
// Сезон відбираємо діапазоном дат, а не функцією YEAR(): її немає в sqlite, а так код однаковий для MySQL і тестів.
class Leaderboard
{
    // Роки, у яких є хоча б один результат, від нового до старого
    public static function seasons(): Collection
    {
        return Item::whereHas('results')
            ->pluck('starts_at')
            ->map(fn ($startsAt) => $startsAt->year)
            ->unique()
            ->sortDesc()
            ->values();
    }

    // Загальний залік: рядок на кожного гонщика з результатом. Порожні фільтри означають «усі».
    // Порядок: очки, потім перемоги, потім подіуми, при повній рівності за іменем.
    public static function standings(?string $category = null, ?int $season = null): Collection
    {
        return self::results($category, $season)
            ->groupBy('user_id')
            ->map(function (Collection $results) {
                $row = self::summarize($results);
                $row->user = $results->first()->user;

                return $row;
            })
            ->sort(fn ($a, $b) => [$b->points, $b->wins, $b->podiums] <=> [$a->points, $a->wins, $a->podiums]
                ?: strcmp($a->user->name, $b->user->name))
            ->values();
    }

    // Лідер рейтингу: перший у заліку останнього сезону з результатами (як на /leaderboard за замовчуванням).
    // Лише він може обрати гоночний номер 1. Null, якщо результатів ще немає.
    public static function leader(): ?User
    {
        $season = self::seasons()->first();

        return $season ? self::standings(null, $season)->first()?->user : null;
    }

    // Підсумок за набором результатів одного гонщика: заїздів, перемог, подіумів, очок.
    // Спільний для рейтингу і сторінки гонщика, щоб рахувати однаково.
    public static function summarize(Collection $results): object
    {
        return (object) [
            'races' => $results->count(),
            'wins' => $results->where('position', 1)->count(),
            'podiums' => $results->filter(fn ($result) => $result->position !== null && $result->position <= 3)->count(),
            'points' => $results->sum('points'),
        ];
    }

    // Рекорди кіл: найшвидше коло кожного завершеного заїзду (траси різні, тому між собою їх не порівнюємо).
    // Новіші заїзди першими. Заїзди без часу кола (дрифт) сюди не потрапляють.
    public static function lapRecords(?string $category = null, ?int $season = null): Collection
    {
        return self::results($category, $season)
            ->whereNotNull('best_lap_ms')
            ->groupBy('item_id')
            ->map(fn (Collection $results) => $results->sortBy('best_lap_ms')->first())
            ->sortByDesc(fn ($result) => $result->item->starts_at)
            ->values();
    }

    // Результати з урахуванням фільтрів разом із гонщиком і заїздом
    private static function results(?string $category, ?int $season): Collection
    {
        return Result::with(['user', 'item.category'])
            ->whereHas('item', fn ($query) => $query
                ->when($category, fn ($query, $slug) => $query->whereRelation('category', 'slug', $slug))
                ->when($season, fn ($query, $year) => $query->whereBetween('starts_at', [
                    Carbon::create($year)->startOfYear(),
                    Carbon::create($year)->endOfYear(),
                ])))
            ->get();
    }
}
