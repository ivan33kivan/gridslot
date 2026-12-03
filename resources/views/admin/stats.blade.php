@extends('layouts.app')

@section('title', 'Статистика · Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    <h1 class="text-3xl font-bold">Статистика</h1>
    <p class="mt-2 text-zinc-400">Цифри рахуються з бази щоразу, коли ви відкриваєте сторінку.</p>

    @php
        $cards = [
            ['Усього заїздів', $stats['items'], 'разом із чернетками й архівними'],
            ['Опубліковано', $stats['published'], 'заїздів видно в каталозі'],
            ['Зареєстрованих користувачів', $stats['users'], 'гонщики, без адміністратора'],
            ['Активних заявок', $stats['applications'], 'скасовані не враховуються'],
        ];
    @endphp

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as [$label, $value, $hint])
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <p class="text-sm text-zinc-400">{{ $label }}</p>
                <p class="mt-2 text-4xl font-extrabold tabular-nums">{{ $value }}</p>
                <p class="mt-1 text-xs text-zinc-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <h2 class="mt-10 text-2xl font-bold">Топ-5 заїздів за активними заявками</h2>
    <p class="mt-1 text-sm text-zinc-400">Натисніть назву заїзду, щоб переглянути всі заявки на нього.</p>

    @if ($top->isEmpty())
        <div class="mt-4 rounded-xl border border-dashed border-zinc-700 p-8 text-center text-zinc-400">
            Активних заявок поки немає.
        </div>
    @else
        <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
            <table class="w-full min-w-3xl text-left text-sm">
                <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">№</th>
                        <th class="px-4 py-3 font-medium">Заїзд</th>
                        <th class="px-4 py-3 font-medium">Статус</th>
                        <th class="px-4 py-3 font-medium">Старт</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right font-medium">Заявки / місця</th>
                        <th class="px-4 py-3 font-medium">Заповненість</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800">
                    @foreach ($top as $item)
                        @php
                            // Частка зайнятих місць у відсотках (місткість завжди не менше 1)
                            $percent = round($item->active_count / $item->capacity * 100);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 text-zinc-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.items.show', $item) }}" class="font-medium hover:text-red-400">{{ $item->title }}</a>
                                <p class="text-xs text-zinc-500">{{ $item->category->name }}</p>
                            </td>
                            <td class="px-4 py-3"><x-status-badge :status="$item->status" /></td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->starts_at->format('d.m.Y, H:i') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $item->active_count }} / {{ $item->capacity }}</td>
                            <td class="px-4 py-3">
                                {{-- Смужка лише ілюструє число, саме число завжди підписане поруч --}}
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 w-28 overflow-hidden rounded-full bg-zinc-800">
                                        <div class="h-full rounded-full bg-red-600" style="width: {{ $percent }}%"></div>
                                    </div>
                                    <span class="whitespace-nowrap text-xs tabular-nums text-zinc-300">{{ $percent }}%</span>
                                    @if ($percent >= 100)
                                        <span class="whitespace-nowrap text-xs text-zinc-500">місць немає</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
