@extends('layouts.app')

@section('title', 'Рейтинг гонщиків · GridSlot')

@section('content')
    <h1 class="text-3xl font-bold">Рейтинг гонщиків</h1>
    <p class="mt-2 text-zinc-400">
        Загальний залік за результатами завершених заїздів. Очки за системою Формули-1:
        {{ implode(', ', App\Models\Result::POINTS) }} за місця з 1 по 10.
    </p>

    @php
        $input = 'mt-1 w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm [color-scheme:dark] focus:border-red-500 focus:outline-none';
        // Кольори місць на подіумі
        $podium = [1 => 'text-amber-300', 2 => 'text-zinc-200', 3 => 'text-orange-400'];
    @endphp

    {{-- Фільтри передаються в адресі (GET), тому сторінку з фільтрами можна зберегти чи надіслати --}}
    <form method="GET" action="{{ route('leaderboard') }}"
          class="mt-6 grid gap-4 rounded-xl border border-zinc-800 bg-zinc-900 p-4 md:grid-cols-4">
        <div>
            <label for="season" class="block text-sm text-zinc-400">Сезон</label>
            <select id="season" name="season" class="{{ $input }}">
                @foreach ($seasons as $year)
                    <option value="{{ $year }}" @selected((string) $season === (string) $year)>{{ $year }}</option>
                @endforeach
                <option value="all" @selected($season === 'all')>Усі сезони</option>
            </select>
        </div>

        <div>
            <label for="category" class="block text-sm text-zinc-400">Категорія</label>
            <select id="category" name="category" class="{{ $input }}">
                <option value="">Усі категорії</option>
                @foreach ($categories as $option)
                    <option value="{{ $option->slug }}" @selected($category === $option->slug)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-3 md:col-span-2 md:justify-end">
            <a href="{{ route('leaderboard') }}"
               class="rounded-md border border-zinc-700 px-4 py-2 text-sm font-semibold hover:bg-zinc-800">
                Скинути
            </a>
            <button type="submit"
                    class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                Показати
            </button>
        </div>
    </form>

    <section class="mt-8">
        <h2 class="text-2xl font-bold">
            Загальний залік
            <span class="text-base font-normal text-zinc-400">
                · {{ $season === 'all' || $season === null ? 'усі сезони' : 'сезон ' . $season }}
            </span>
        </h2>

        @if ($standings->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-zinc-700 p-10 text-center text-zinc-400">
                За вибраними фільтрами результатів поки немає.
                <a href="{{ route('leaderboard') }}" class="mt-3 block font-semibold text-red-400 hover:text-red-300">Скинути фільтри</a>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
                <table class="w-full min-w-xl text-left text-sm">
                    <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="w-16 px-4 py-3 font-medium">Місце</th>
                            <th class="px-4 py-3 font-medium">Гонщик</th>
                            <th class="px-4 py-3 text-right font-medium">Заїздів</th>
                            <th class="px-4 py-3 text-right font-medium">Перемог</th>
                            <th class="px-4 py-3 text-right font-medium">Подіумів</th>
                            <th class="px-4 py-3 text-right font-medium">Очки</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @foreach ($standings as $row)
                            <tr>
                                <td @class(['px-4 py-3 text-lg font-bold', $podium[$loop->iteration] ?? 'text-zinc-400'])>{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <span class="flex items-center gap-3">
                                        <x-avatar :user="$row->user" size="sm" />
                                        <span class="font-medium">{{ $row->user->name }}</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">{{ $row->races }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->wins }}</td>
                                <td class="px-4 py-3 text-right">{{ $row->podiums }}</td>
                                <td class="px-4 py-3 text-right text-base font-bold">{{ $row->points }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="mt-12">
        <h2 class="text-2xl font-bold">Рекорди кіл</h2>
        <p class="mt-1 text-sm text-zinc-400">Найшвидше коло кожного завершеного заїзду. Траси різні, тому час між заїздами не порівнюємо.</p>

        @if ($records->isEmpty())
            <p class="mt-4 text-zinc-400">За вибраними фільтрами заїздів із заміром часу немає.</p>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($records as $record)
                    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-red-400">
                            {{ $record->item->category->name }} · {{ $record->item->starts_at->format('d.m.Y') }}
                        </p>
                        <a href="{{ route('items.show', $record->item) }}" class="mt-1 block font-semibold hover:text-red-400">
                            {{ $record->item->title }}
                        </a>
                        <p class="mt-3 font-mono text-2xl font-bold text-violet-300">{{ $record->best_lap }}</p>
                        <p class="mt-2 flex items-center gap-2 text-sm text-zinc-300">
                            <x-avatar :user="$record->user" size="sm" />
                            {{ $record->user->name }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
