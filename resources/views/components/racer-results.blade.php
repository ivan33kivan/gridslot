@props(['results', 'itemRoute' => 'items.show'])

{{-- Результати одного гонщика: заїзд, дата, місце, найкраще коло, очки і сума внизу.
     itemRoute: куди веде назва заїзду (публічна сторінка або сторінка в адмінці). --}}
@php
    $podium = [1 => 'text-amber-300', 2 => 'text-zinc-200', 3 => 'text-orange-400'];
@endphp

<div {{ $attributes->class(['overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900']) }}>
    <table class="w-full min-w-2xl text-left text-sm">
        <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
            <tr>
                <th class="px-4 py-3 font-medium">Заїзд</th>
                <th class="px-4 py-3 font-medium">Дата</th>
                <th class="px-4 py-3 font-medium">Місце</th>
                <th class="px-4 py-3 font-medium">Найкраще коло</th>
                <th class="px-4 py-3 text-right font-medium">Очки</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-800">
            @foreach ($results as $result)
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route($itemRoute, $result->item) }}" class="font-medium hover:text-red-400">{{ $result->item->title }}</a>
                        <p class="text-xs text-zinc-500">{{ $result->item->category->name }}</p>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-zinc-400">{{ $result->item->starts_at->format('d.m.Y') }}</td>
                    <td @class(['px-4 py-3 font-bold', $podium[$result->position] ?? 'text-zinc-300'])>
                        @if ($result->position)
                            {{ $result->position }}
                        @else
                            <span class="text-xs font-normal text-zinc-500">не фінішував</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-mono">{{ $result->best_lap ?? '—' }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ $result->points }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="border-t border-zinc-800">
            <tr>
                <td colspan="4" class="px-4 py-3 text-right text-zinc-400">Разом очок</td>
                <td class="px-4 py-3 text-right text-base font-bold">{{ $results->sum('points') }}</td>
            </tr>
        </tfoot>
    </table>
</div>
