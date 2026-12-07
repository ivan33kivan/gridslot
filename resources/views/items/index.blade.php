@extends('layouts.app')

@section('title', 'Каталог заїздів · GridSlot')

@section('content')
    @php
        // Спільні класи для полів форми; color-scheme:dark робить календар темним
        $input = 'mt-1 w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm [color-scheme:dark] focus:border-red-500 focus:outline-none';
    @endphp

    <h1 class="text-3xl font-bold">Каталог заїздів</h1>
    <p class="mt-2 text-zinc-400">Обери дисципліну й дату, а потім відкрий заїзд, щоб подати заявку.</p>

    <form method="GET" action="{{ url('/items') }}"
          class="mt-6 grid gap-4 rounded-xl border border-zinc-800 bg-zinc-900 p-4 md:grid-cols-5">
        <div class="md:col-span-2">
            <label for="q" class="block text-sm text-zinc-400">Пошук за назвою</label>
            <input type="text" id="q" name="q" value="{{ request('q') }}"
                   placeholder="Наприклад, спринт" class="{{ $input }}">
        </div>

        <div>
            <label for="category" class="block text-sm text-zinc-400">Категорія</label>
            <select id="category" name="category" class="{{ $input }}">
                <option value="">Усі категорії</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                        {{ $category->name }}
                    </option>
                @endforeach
                {{-- Не категорія з бази, а відбір заїздів, які вже закінчились (ItemController@index) --}}
                <option disabled>──────────</option>
                <option value="{{ $finishedValue }}" @selected(request('category') === $finishedValue)>Завершені заїзди</option>
            </select>
        </div>

        <div>
            <label for="date_from" class="block text-sm text-zinc-400">Старт від</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="{{ $input }}">
        </div>

        <div>
            <label for="date_to" class="block text-sm text-zinc-400">Старт до</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="{{ $input }}">
        </div>

        <div class="flex gap-3 md:col-span-5 md:justify-end">
            <a href="{{ url('/items') }}"
               class="rounded-md border border-zinc-700 px-4 py-2 text-sm font-semibold hover:bg-zinc-800">
                Скинути
            </a>
            <button type="submit"
                    class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                Знайти
            </button>
        </div>
    </form>

    @if ($items->isNotEmpty())
        {{-- total() рахує всі знайдені заїзди, а не лише ті, що на цій сторінці --}}
        <p class="mt-6 text-sm text-zinc-400">Знайдено заїздів: {{ $items->total() }}</p>

        <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                <x-item-card :item="$item" />
            @endforeach
        </div>

        {{-- Посилання на сторінки у стилі сайту (шаблон partials/pagination) --}}
        {{ $items->links('partials.pagination') }}
    @else
        <div class="mt-8 rounded-xl border border-dashed border-zinc-700 p-10 text-center text-zinc-400">
            За вашим запитом нічого не знайдено. Спробуйте змінити умови пошуку.
            <a href="{{ url('/items') }}" class="mt-3 block font-semibold text-red-400 hover:text-red-300">Скинути фільтри</a>
        </div>
    @endif
@endsection