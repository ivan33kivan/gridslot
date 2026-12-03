<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Керування заїздами в адмінпанелі: усі CRUD-дії, публікація й архівування
class ItemController extends Controller
{
    // Таблиця всіх заїздів, зокрема чернеток і архівних. Нові зверху.
    public function index()
    {
        $items = Item::with('category')
            ->withActiveCount()
            ->latest('id')
            ->get();

        return view('admin.items.index', compact('items'));
    }

    public function create()
    {
        return view('admin.items.create', [
            'item' => new Item(), // порожній заїзд, щоб форма була спільною зі сторінкою редагування
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateItem($request);

        // Автор заїзду. Входу ще немає (з'явиться на етапі 7), тому поки беремо адміністратора з бази.
        $data['created_by'] = $request->user()?->id ?? User::where('role', 'admin')->value('id');

        // Новий заїзд завжди починає як чернетка, у каталозі його ще не видно
        $data['status'] = 'draft';

        $item = Item::create($data);

        return redirect()->route('admin.items.show', $item)
            ->with('success', "Заїзд «{$item->title}» збережено як чернетку. Перевірте дані й опублікуйте його.");
    }

    // Інформація про заїзд і всі заявки на нього
    public function show(Item $item)
    {
        $item->load(['category', 'author']);

        $applications = $item->applications()->with('user')->latest()->get();

        return view('admin.items.show', compact('item', 'applications'));
    }

    public function edit(Item $item)
    {
        return view('admin.items.edit', [
            'item' => $item,
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Item $item)
    {
        $item->update($this->validateItem($request));

        return redirect()->route('admin.items.show', $item)
            ->with('success', "Зміни в заїзді «{$item->title}» збережено.");
    }

    public function destroy(Item $item)
    {
        // Якщо на заїзд хоч раз подавали заявку (навіть потім скасовану), видаляти не можна:
        // зникла б історія заявок гонщиків. Такий заїзд тільки архівують.
        if ($item->applications()->exists()) {
            return back()->with('error', "Заїзд «{$item->title}» не можна видалити, бо на нього вже подавали заявки. Перенесіть його в архів.");
        }

        $item->delete();

        // Разом із заїздом прибираємо його фото з диска
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        return redirect()->route('admin.items.index')
            ->with('success', "Заїзд «{$item->title}» видалено.");
    }

    public function publish(Item $item)
    {
        $item->update(['status' => 'published']);

        return back()->with('success', "Заїзд «{$item->title}» опубліковано. Тепер він є в каталозі.");
    }

    public function archive(Item $item)
    {
        $item->update(['status' => 'archived']);

        return back()->with('success', "Заїзд «{$item->title}» перенесено в архів. Нові заявки на нього не приймаються.");
    }

    // Найпростіша перевірка форми, щоб у базу не потрапили порожні поля.
    // На етапі 6 її замінять StoreItemRequest і UpdateItemRequest з повними правилами.
    private function validateItem(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);
    }
}
