<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Особистий кабінет. Маршрут під middleware auth, тому користувач тут завжди є.
class CabinetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Заявки беремо через зв'язок користувача: у вибірку потрапляють лише його власні.
        // Разом підтягуємо заїзди з категоріями і кількістю активних заявок (щоб знати вільні місця).
        $applications = $user->applications()
            ->with(['item' => fn ($query) => $query->withActiveCount()->with('category')])
            ->latest()
            ->get();

        // Майбутні: активні заявки на заїзди, що ще не почалися. Решта (скасовані й минулі) іде в історію.
        [$upcoming, $history] = $applications->partition(
            fn ($application) => $application->status === 'active' && $application->item->starts_at->isFuture()
        );

        // Найближчий заїзд першим
        $upcoming = $upcoming->sortBy(fn ($application) => $application->item->starts_at)->values();

        return view('cabinet.index', compact('user', 'applications', 'upcoming', 'history'));
    }
}
