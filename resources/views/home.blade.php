@extends('layouts.app')

@section('title', 'GridSlot')

@section('content')
    <section class="rounded-2xl border border-zinc-800 bg-zinc-900 px-6 py-12 md:px-12">
        <p class="text-sm font-semibold uppercase tracking-widest text-red-400">Любительські автоперегони</p>
        <h1 class="mt-3 text-4xl font-extrabold md:text-5xl">Займи своє місце на старті</h1>
        <p class="mt-4 max-w-2xl text-zinc-300">
            GridSlot допомагає записатися на картинг, дрифт, ралі-спринт і командний ендуранс.
            Обирай заїзд, дивись, скільки лишилося вільних місць, і подавай заявку онлайн.
            Організатор бачить усі заявки, а система не дає записати більше людей, ніж є місць.
        </p>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ url('/items') }}"
               class="rounded-md bg-red-600 px-5 py-3 font-semibold text-white hover:bg-red-500">
                Перейти до каталогу
            </a>
            @guest
                <a href="{{ url('/register') }}"
                   class="rounded-md border border-zinc-700 px-5 py-3 font-semibold hover:bg-zinc-800">
                    Зареєструватися
                </a>
                <a href="{{ url('/login') }}"
                   class="rounded-md px-5 py-3 font-semibold text-zinc-300 hover:text-white">
                    Увійти
                </a>
            @else
                <a href="{{ url('/cabinet') }}"
                   class="rounded-md border border-zinc-700 px-5 py-3 font-semibold hover:bg-zinc-800">
                    Мій кабінет
                </a>
            @endguest
        </div>
    </section>

    <section class="mt-12">
        <div class="flex items-end justify-between gap-4">
            <h2 class="text-2xl font-bold">Найближчі заїзди</h2>
            <a href="{{ url('/items') }}" class="text-sm text-red-400 hover:text-red-300">Усі заїзди →</a>
        </div>

        @if (count($items) > 0)
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <x-item-card :item="$item" />
                @endforeach
            </div>
        @else
            <p class="mt-6 text-zinc-400">Найближчих заїздів поки немає.</p>
        @endif
    </section>

    {{-- Топ-3 останнього сезону, у якому є результати. Без результатів блок не показуємо. --}}
    @if ($leaders->isNotEmpty())
        <section class="mt-12">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-2xl font-bold">Лідери сезону {{ $season }}</h2>
                <a href="{{ route('leaderboard') }}" class="text-sm text-red-400 hover:text-red-300">Увесь рейтинг →</a>
            </div>

            @php
                $medal = [1 => 'border-amber-500/60 text-amber-300', 2 => 'border-zinc-500/60 text-zinc-200', 3 => 'border-orange-600/60 text-orange-400'];
            @endphp

            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                @foreach ($leaders as $row)
                    <div class="flex items-center gap-4 rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                        <span @class(['flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2 text-lg font-extrabold', $medal[$loop->iteration]])>
                            {{ $loop->iteration }}
                        </span>
                        <x-avatar :user="$row->user" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ $row->user->name }}</p>
                            <p class="text-sm text-zinc-400">Очки: <span class="font-semibold text-zinc-100">{{ $row->points }}</span> · перемог: {{ $row->wins }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection