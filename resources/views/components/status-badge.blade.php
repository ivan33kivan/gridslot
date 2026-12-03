@props(['status'])

@php
    // Підпис і колір для статусу заїзду або заявки
    [$label, $colors] = match ($status) {
        'draft' => ['Чернетка', 'border-zinc-600 text-zinc-300'],
        'published' => ['Опубліковано', 'border-green-700 bg-green-950 text-green-300'],
        'archived' => ['В архіві', 'border-amber-700 bg-amber-950 text-amber-300'],
        'active' => ['Активна', 'border-green-700 bg-green-950 text-green-300'],
        'cancelled' => ['Скасована', 'border-zinc-700 text-zinc-400'],
        default => [$status, 'border-zinc-700 text-zinc-300'],
    };
@endphp

<span {{ $attributes->class(['inline-block whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-medium', $colors]) }}>
    {{ $label }}
</span>
