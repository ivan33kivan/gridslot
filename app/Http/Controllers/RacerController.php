<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Achievements;
use App\Support\Leaderboard;
use Illuminate\Http\Request;

// Публічна сторінка гонщика: профіль, статистика, досягнення, історія результатів
class RacerController extends Controller
{
    public function show(Request $request, User $user)
    {
        // Сторінки адміністратора немає, приховану бачать лише власник і адмін. Для решти 404,
        // щоб навіть не було видно, що такий гонщик існує.
        abort_unless($user->racerPageVisibleTo($request->user()), 404);

        // Усі результати гонщика з заїздами і категоріями, новіші першими
        $results = $user->results()
            ->with('item.category')
            ->get()
            ->sortByDesc(fn ($result) => $result->item->starts_at)
            ->values();

        // Сезон той самий, що рейтинг показує за замовчуванням: останній рік, у якому є результати.
        // Поки результатів немає ніде, беремо поточний рік.
        $season = Leaderboard::seasons()->first() ?? now()->year;
        $stats = [
            'season' => Leaderboard::summarize($results->filter(fn ($result) => $result->item->starts_at->year === $season)),
            'all' => Leaderboard::summarize($results),
        ];

        // Найкраще місце за весь час (null, якщо жодного разу не фінішував)
        $bestPosition = $results->whereNotNull('position')->min('position');

        // Улюблена категорія: де найбільше результатів; при рівності перша за назвою
        $favoriteCategory = $results->groupBy('item.category.name')
            ->map->count()
            ->sortKeys()
            ->sortDesc()
            ->keys()
            ->first();

        $achievements = Achievements::for($results);

        return view('racers.show', compact('user', 'results', 'season', 'stats', 'bestPosition', 'favoriteCategory', 'achievements'));
    }
}
