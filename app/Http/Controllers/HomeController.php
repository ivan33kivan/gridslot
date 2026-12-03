<?php

namespace App\Http\Controllers;

use App\Models\Item;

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

        return view('home', compact('items'));
    }
}