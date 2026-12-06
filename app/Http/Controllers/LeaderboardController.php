<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Leaderboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

// Публічний рейтинг гонщиків: залік за очками і рекорди кіл з фільтрами за категорією і сезоном
class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        // Як і в каталозі, неправильні параметри адреси просто ігноруємо
        $filters = Validator::make($request->query(), [
            'category' => ['nullable', 'string', 'max:100'],
            'season' => ['nullable', 'regex:/^(all|\d{4})$/'],
        ])->valid();

        $seasons = Leaderboard::seasons();

        // За замовчуванням останній сезон, у якому є результати. «all» означає всі сезони разом.
        $season = $filters['season'] ?? $seasons->first();
        $year = $season === 'all' || $season === null ? null : (int) $season;
        $category = $filters['category'] ?? null;

        $standings = Leaderboard::standings($category, $year);
        $records = Leaderboard::lapRecords($category, $year);
        $categories = Category::orderBy('id')->get();

        return view('leaderboard.index', compact('standings', 'records', 'categories', 'seasons', 'season', 'category'));
    }
}
