@props(['results'])

{{-- Публічна таблиця результатів заїзду: місце, гонщик, найкраще коло, очки.
     Email гонщиків тут не показуємо: сторінку бачать усі. --}}
@php
    // Спершу фінішували за місцями, потім ті, хто не фінішував (за іменем)
    $results = $results->sortBy(fn ($result) => [$result->position ?? PHP_INT_MAX, $result->user->name])->values();
    // Найшвидше коло заїзду, його виділяємо
    $fastest = $results->whereNotNull('best_lap_ms')->min('best_lap_ms');
    // Кольори місць на подіумі
    $podium = [1 => 'text-amber-300', 2 => 'text-zinc-200', 3 => 'text-orange-400'];
@endphp

<div {{ $attributes->class(['overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900']) }}>
    <table class="w-full min-w-lg text-left text-sm">
        <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
            <tr>
                <th class="w-16 px-4 py-3 font-medium">Місце</th>
                <th class="px-4 py-3 font-medium">Гонщик</th>
                <th class="px-4 py-3 font-medium">Найкраще коло</th>
                <th class="px-4 py-3 text-right font-medium">Очки</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-800">
            @foreach ($results as $result)
                <tr>
                    <td @class(['px-4 py-3 text-lg font-bold', $podium[$result->position] ?? 'text-zinc-400'])>
                        {{ $result->position ?? '—' }}
                    </td>
                    <td class="px-4 py-3">
                        <span class="flex items-center gap-3">
                            <x-avatar :user="$result->user" size="sm" />
                            <span class="font-medium">{{ $result->user->name }}</span>
                            @if ($result->position === null)
                                <span class="text-xs text-zinc-500">не фінішував</span>
                            @endif
                        </span>
                    </td>
                    <td class="px-4 py-3 font-mono">
                        @if ($result->best_lap_ms === null)
                            <span class="text-zinc-600">—</span>
                        @elseif ($result->best_lap_ms === $fastest)
                            <span class="rounded-md bg-violet-950 px-2 py-0.5 font-semibold text-violet-300" title="Найшвидше коло заїзду">
                                {{ $result->best_lap }}
                            </span>
                            <span class="ml-1 font-sans text-xs text-violet-300">найшвидше</span>
                        @else
                            {{ $result->best_lap }}
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-semibold">{{ $result->points }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
