<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;

class ItemController extends Controller
{
    // Каталог опублікованих заїздів. Пошук, фільтри й пагінацію додамо на етапі 10.
    public function index()
    {
        $items = Item::published()
            ->with('category')
            ->withActiveCount()
            ->orderByRaw('starts_at < ?', [now()]) // спочатку майбутні, потім минулі
            ->orderBy('starts_at')
            ->get();

        $categories = Category::orderBy('id')->get();

        return view('items.index', compact('items', 'categories'));
    }

    // Детальна сторінка. Laravel сам знаходить заїзд за id з адреси або повертає 404.
    public function show(Item $item)
    {
        // Чернетку бачить лише адміністратор, для інших її ніби не існує
        abort_if($item->status === 'draft' && ! auth()->user()?->isAdmin(), 404);

        $item->load('category');

        return view('items.show', compact('item'));
    }
}