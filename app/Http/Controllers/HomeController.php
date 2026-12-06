<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Support\Leaderboard;

class HomeController extends Controller
{
    // Головна: актуальні заїзди (опубліковані, старт ще попереду), найближчі першими
    public function index()
    {
        $items = Item::published()
            ->upcoming()
            ->with('category')
            ->withActiveCount()
            ->orderBy('starts_at')
            ->take(6)
            ->get();

        // Лідери останнього сезону, у якому є результати (топ-3 загального заліку)
        $season = Leaderboard::seasons()->first();
        $leaders = $season ? Leaderboard::standings(null, $season)->take(3) : collect();

        return view('home', compact('items', 'leaders', 'season'));
    }
}