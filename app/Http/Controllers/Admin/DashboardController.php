<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Item;

// Головна сторінка адмінпанелі: короткі цифри і переходи до розділів
class DashboardController extends Controller
{
    public function index()
    {
        // Заявки, щодо яких адміністратор ще може прийняти рішення:
        // активні, на розгляді, а заїзд опублікований і ще не почався
        $pending = fn ($query) => $query->where('status', 'active')->where('admission', 'pending');

        $counts = [
            'published' => Item::where('status', 'published')->count(),
            'draft' => Item::where('status', 'draft')->count(),
            'archived' => Item::where('status', 'archived')->count(),
            'applications' => Application::where('status', 'active')->count(),
            'pending' => Application::where($pending)
                ->whereHas('item', fn ($query) => $query->published()->upcoming())
                ->count(),
        ];

        // Заїзди, де є такі заявки, з їхньою кількістю: щоб одразу перейти до рішення
        $pendingItems = Item::published()->upcoming()
            ->whereHas('applications', $pending)
            ->withCount(['applications as pending_count' => $pending])
            ->orderBy('starts_at')
            ->get();

        return view('admin.dashboard', compact('counts', 'pendingItems'));
    }
}
