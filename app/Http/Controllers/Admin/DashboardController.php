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
        $counts = [
            'published' => Item::where('status', 'published')->count(),
            'draft' => Item::where('status', 'draft')->count(),
            'archived' => Item::where('status', 'archived')->count(),
            'applications' => Application::where('status', 'active')->count(),
        ];

        return view('admin.dashboard', compact('counts'));
    }
}
