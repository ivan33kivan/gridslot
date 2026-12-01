<?php

namespace App\Http\Controllers;

use App\Support\TestData;

class ItemController extends Controller
{
    // Каталог: список заїздів і категорії для фільтра
    public function index()
    {
        return view('items.index', [
            'items' => TestData::items(),
            'categories' => TestData::categories(),
        ]);
    }

    // Детальна сторінка одного заїзду
    public function show(int $item)
    {
        // Поки шукаємо в тестовому масиві, на етапі 4 тут буде модель Item
        $found = collect(TestData::items())->firstWhere('id', $item);

        // Заїзду з таким id немає, тож відповідаємо HTTP 404
        abort_if(! $found, 404);

        return view('items.show', ['item' => $found]);
    }
}