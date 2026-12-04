@extends('layouts.app')

@section('title', 'Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    <h1 class="text-3xl font-bold">Адмінпанель</h1>
    <p class="mt-2 text-zinc-400">Тут створюють і публікують заїзди, стежать за заявками гонщиків.</p>

    @php
        $cards = [
            ['Опубліковано', $counts['published'], 'заїздів у каталозі'],
            ['Чернетки', $counts['draft'], 'ще не видно гонщикам'],
            ['В архіві', $counts['archived'], 'заявки закрито'],
            ['Активних заявок', $counts['applications'], 'на всі заїзди'],
            ['Заявок на розгляді', $counts['pending'], 'чекають рішення про допуск'],
        ];
    @endphp

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($cards as [$label, $value, $hint])
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <p class="text-sm text-zinc-400">{{ $label }}</p>
                <p class="mt-2 text-4xl font-extrabold">{{ $value }}</p>
                <p class="mt-1 text-xs text-zinc-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    {{-- Куди йти, щоб прийняти рішення: заїзди з заявками на розгляді, найближчі першими --}}
    @if ($pendingItems->isNotEmpty())
        <div class="mt-6 rounded-xl border border-sky-800 bg-zinc-900 p-5">
            <h2 class="text-lg font-semibold">Чекають рішення про допуск</h2>
            <ul class="mt-3 divide-y divide-zinc-800 text-sm">
                @foreach ($pendingItems as $pendingItem)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <a href="{{ route('admin.items.show', $pendingItem) }}" class="font-medium hover:text-red-400">
                            {{ $pendingItem->title }}
                        </a>
                        <span class="text-zinc-400">
                            {{ $pendingItem->starts_at->format('d.m.Y, H:i') }} ·
                            <span class="font-semibold text-sky-300">на розгляді: {{ $pendingItem->pending_count }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-8 grid gap-4 md:grid-cols-3">
        <a href="{{ route('admin.items.index') }}"
           class="block rounded-xl border border-zinc-800 bg-zinc-900 p-5 hover:border-red-600">
            <h2 class="text-lg font-semibold">Усі заїзди →</h2>
            <p class="mt-1 text-sm text-zinc-400">Таблиця заїздів: перегляд, редагування, публікація, архів і видалення.</p>
        </a>
        <a href="{{ route('admin.items.create') }}"
           class="block rounded-xl border border-zinc-800 bg-zinc-900 p-5 hover:border-red-600">
            <h2 class="text-lg font-semibold">Новий заїзд →</h2>
            <p class="mt-1 text-sm text-zinc-400">Створений заїзд спершу буде чернеткою. Гонщики побачать його після публікації.</p>
        </a>
        <a href="{{ route('admin.stats') }}"
           class="block rounded-xl border border-zinc-800 bg-zinc-900 p-5 hover:border-red-600">
            <h2 class="text-lg font-semibold">Статистика →</h2>
            <p class="mt-1 text-sm text-zinc-400">Загальні цифри і п'ять заїздів, на які подано найбільше заявок.</p>
        </a>
    </div>
@endsection
