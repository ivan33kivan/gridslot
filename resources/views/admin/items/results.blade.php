@extends('layouts.app')

@section('title', 'Результати: ' . $item->title . ' · Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    <a href="{{ route('admin.items.show', $item) }}" class="text-sm text-zinc-400 hover:text-white">← До заїзду</a>

    <h1 class="mt-4 text-3xl font-bold">Результати заїзду</h1>
    <p class="mt-1 text-lg text-zinc-300">{{ $item->title }}</p>
    <p class="mt-1 text-sm text-zinc-500">
        {{ $item->category->name }} · {{ $item->starts_at->format('d.m.Y, H:i') }} · допущених учасників: {{ $participants->count() }}
    </p>

    @if ($participants->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-zinc-700 p-8 text-center text-zinc-400">
            На цей заїзд нікого не допустили, тому вносити результати нікому.
        </div>
    @else
        <div class="mt-4 rounded-xl border border-zinc-800 bg-zinc-900 p-4 text-sm text-zinc-400">
            Місце від 1 до {{ $participants->count() }}, кожне лише раз. Порожнє місце означає, що гонщик не фінішував.
            Найкраще коло у форматі хв:сс.ммм, наприклад <span class="font-mono text-zinc-200">1:23.456</span>.
            Якщо час не міряли (дрифт), поле лишіть порожнім. Повторне збереження замінює попередні результати.
        </div>

        @php
            $field = fn (string $name) => 'w-full rounded-md border bg-zinc-950 px-3 py-2 text-sm [color-scheme:dark] focus:outline-none '
                . ($errors->has($name) ? 'border-red-500' : 'border-zinc-700 focus:border-red-500');
        @endphp

        <form method="POST" action="{{ route('admin.items.results.update', $item) }}" class="mt-6">
            @csrf
            @method('PUT')

            <div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
                <table class="w-full min-w-2xl text-left text-sm">
                    <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Гонщик</th>
                            <th class="w-36 px-4 py-3 font-medium">Місце</th>
                            <th class="w-44 px-4 py-3 font-medium">Найкраще коло</th>
                            <th class="w-24 px-4 py-3 text-right font-medium">Очки</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @foreach ($participants as $application)
                            @php
                                $id = $application->user_id;
                                $saved = $results[$id] ?? null; // уже внесений результат, якщо є
                            @endphp
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <x-admin.user-card :user="$application->user" />
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" name="results[{{ $id }}][position]" min="1" max="{{ $participants->count() }}"
                                           value="{{ old("results.$id.position", $saved?->position) }}"
                                           aria-label="Місце: {{ $application->user->name }}"
                                           class="{{ $field("results.$id.position") }}">
                                    @error("results.$id.position") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" name="results[{{ $id }}][best_lap]" placeholder="1:23.456" inputmode="decimal"
                                           value="{{ old("results.$id.best_lap", $saved?->best_lap) }}"
                                           aria-label="Найкраще коло: {{ $application->user->name }}"
                                           class="{{ $field("results.$id.best_lap") }} font-mono">
                                    @error("results.$id.best_lap") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    {{-- Очки за вже збереженим місцем. Після збереження перерахуються. --}}
                                    {{ $saved ? $saved->points : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="submit"
                    class="mt-6 rounded-md bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-500">
                Зберегти результати
            </button>
        </form>
    @endif
@endsection
