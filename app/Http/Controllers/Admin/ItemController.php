<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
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

    // StoreItemRequest перевіряє форму ще до виклику методу: сюди доходять тільки правильні дані
    public function store(StoreItemRequest $request)
    {
        // Файл не пишемо в базу напряму, у базі зберігається лише шлях до нього
        $data = $request->safe()->except('image');

        // Фото кладемо на диск public у папку items. store() дає файлу унікальне ім'я і повертає шлях.
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('items', 'public');
        }

        // Автор заїзду: адміністратор, який зараз увійшов
        $data['created_by'] = $request->user()->id;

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

        // Разом із гонщиком рахуємо його досвід: у скількох уже завершених заїздах його допускали
        // (заявка допущена, не скасована, а заїзд закінчився). Один підзапит на весь список.
        $applications = $item->applications()
            ->with(['user' => fn ($query) => $query->withCount([
                'applications as finished_races_count' => fn ($q) => $q
                    ->where('status', 'active')
                    ->where('admission', 'admitted')
                    ->whereRelation('item', 'ends_at', '<', now()),
            ])])
            ->latest()
            ->get();

        return view('admin.items.show', compact('item', 'applications'));
    }

    public function edit(Item $item)
    {
        return view('admin.items.edit', [
            'item' => $item,
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item)
    {
        $data = $request->safe()->except('image');

        // Нове фото замінює старе. Старий файл видаляємо, щоб на диску не лишалося непотрібних фото.
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('items', 'public');

            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }

            $data['image_path'] = $newPath;
        }

        $item->update($data);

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
}
