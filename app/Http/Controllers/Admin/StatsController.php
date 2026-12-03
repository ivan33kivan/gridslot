<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Item;
use App\Models\User;

// Статистика для адміністратора. Усі цифри рахуються з бази щоразу, коли відкривають сторінку.
class StatsController extends Controller
{
    public function index()
    {
        $stats = [
            'items' => Item::count(),
            'published' => Item::where('status', 'published')->count(),
            'users' => User::where('role', 'user')->count(), // гонщики, без адміністраторів
            'applications' => Application::where('status', 'active')->count(),
        ];

        // П'ять заїздів із найбільшою кількістю активних заявок. Заїзди без жодної активної заявки не беремо.
        // withActiveCount додає поле active_count, за ним і сортуємо.
        $top = Item::with('category')
            ->withActiveCount()
            ->whereHas('activeApplications')
            ->orderByDesc('active_count')
            ->orderBy('starts_at')
            ->take(5)
            ->get();

        return view('admin.stats', compact('stats', 'top'));
    }
}
