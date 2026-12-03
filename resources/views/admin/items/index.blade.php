@extends('layouts.app')

@section('title', 'Заїзди · Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">Заїзди</h1>
            <p class="mt-2 text-zinc-400">Усього {{ $items->count() }}, разом із чернетками й архівними.</p>
        </div>
        <a href="{{ route('admin.items.create') }}"
           class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
            + Новий заїзд
        </a>
    </div>

    {{-- На вузькому екрані таблицю можна гортати вбік --}}
    <div class="mt-6 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
        <table class="w-full min-w-4xl text-left text-sm">
            <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Назва</th>
                    <th class="px-4 py-3 font-medium">Категорія</th>
                    <th class="px-4 py-3 font-medium">Старт</th>
                    <th class="px-4 py-3 font-medium">Статус</th>
                    <th class="whitespace-nowrap px-4 py-3 font-medium">Заявки / місця</th>
                    <th class="px-4 py-3 text-right font-medium">Дії</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-800">
                @forelse ($items as $item)
                    <tr class="hover:bg-zinc-800/40">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.items.show', $item) }}" class="font-medium hover:text-red-400">
                                {{ $item->title }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-zinc-400">{{ $item->category->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->starts_at->format('d.m.Y, H:i') }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$item->status" /></td>
                        <td @class(['whitespace-nowrap px-4 py-3', 'font-semibold text-red-400' => $item->free_places < 1])>
                            {{ $item->active_count }} / {{ $item->capacity }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.items.show', $item) }}"
                                   class="whitespace-nowrap rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-200 hover:bg-zinc-800">
                                    Переглянути
                                </a>
                                <x-admin.item-actions :item="$item" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-zinc-400">
                            Заїздів ще немає. Створіть перший кнопкою «Новий заїзд».
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
