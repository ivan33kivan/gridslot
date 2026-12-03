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
        ];
    @endphp

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as [$label, $value, $hint])
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <p class="text-sm text-zinc-400">{{ $label }}</p>
                <p class="mt-2 text-4xl font-extrabold">{{ $value }}</p>
                <p class="mt-1 text-xs text-zinc-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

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
