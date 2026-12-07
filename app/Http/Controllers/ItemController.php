<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ItemController extends Controller
{
    // Значення пункту «Завершені заїзди» у списку категорій каталогу
    public const FINISHED = 'finished';

    // Каталог опублікованих заїздів з пошуком, фільтрами і пагінацією.
    // Параметри приходять з адреси: /items?q=спринт&category=karting&date_from=2026-12-01&date_to=2026-12-31&page=2
    public function index(Request $request)
    {
        // Беремо лише правильні значення. Неправильні (наприклад, дату, яку вручну зіпсували в адресі)
        // просто ігноруємо, щоб каталог не падав і не показував помилку.
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ])->valid();

        // «Завершені заїзди» стоїть у списку категорій окремим пунктом. Це не категорія з бази,
        // а відбір за часом: заїзд будь-якої дисципліни, який уже закінчився.
        $category = $filters['category'] ?? null;
        $finished = $category === self::FINISHED;

        // when() додає умову, лише якщо поле заповнене. Тому всі фільтри працюють разом у будь-якому поєднанні.
        $items = Item::published()
            ->with('category')
            ->withActiveCount()
            // Пошук за частиною назви
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('title', 'like', "%{$q}%"))
            ->when($finished, fn ($query) => $query->where('ends_at', '<', now()))
            // Справжня категорія задається slug-ом, тому шукаємо через зв'язок category
            ->when($category && ! $finished, fn ($query) => $query->whereRelation('category', 'slug', $category))
            // Діапазон дат старту, обидві межі включно
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('starts_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('starts_at', '<=', $date))
            // Завершені показуємо від найсвіжішого. В інших випадках спочатку майбутні, потім минулі.
            ->when($finished,
                fn ($query) => $query->orderByDesc('starts_at'),
                fn ($query) => $query->orderByRaw('starts_at < ?', [now()])->orderBy('starts_at'))
            // 9 заїздів на сторінку. withQueryString() дописує фільтри в посилання сторінок,
            // щоб на другій сторінці пошук і фільтри не губилися.
            ->paginate(9)
            ->withQueryString();

        $categories = Category::orderBy('id')->get();

        return view('items.index', ['items' => $items, 'categories' => $categories, 'finishedValue' => self::FINISHED]);
    }

    // Детальна сторінка. Laravel сам знаходить заїзд за id з адреси або повертає 404.
    public function show(Request $request, Item $item)
    {
        // Чернетку бачить лише адміністратор, для інших її ніби не існує
        abort_if($item->status === 'draft' && ! $request->user()?->isAdmin(), 404);

        $item->load('category');

        // Заявка поточного користувача на цей заїзд: від неї залежить, яку кнопку показати.
        // Для гостя або того, хто ще не подавав, тут буде null.
        $application = $request->user()?->applications()->where('item_id', $item->id)->first();

        // Результати заїзду разом із гонщиками (порожньо, поки адміністратор їх не вніс)
        $results = $item->results()->with('user')->get();

        return view('items.show', compact('item', 'application', 'results'));
    }
}