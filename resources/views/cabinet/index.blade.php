@extends('layouts.app')

@section('title', 'Особистий кабінет · GridSlot')

@section('content')
    @php
        $next = $upcoming->first(); // найближчий заїзд, на який записаний користувач
    @endphp

    <h1 class="text-3xl font-bold">Особистий кабінет</h1>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <div class="flex items-center gap-4 rounded-xl border border-zinc-800 bg-zinc-900 p-5">
            <x-avatar :user="$user" size="lg" />
            <div class="min-w-0">
                <p class="text-lg font-semibold">{{ $user->name }}</p>
                <p class="break-all text-sm text-zinc-400">{{ $user->email }}</p>
                <p class="mt-1 text-xs text-zinc-500">У GridSlot з {{ $user->created_at->format('d.m.Y') }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('profile.edit') }}"
                       class="inline-block rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-semibold hover:bg-zinc-800">
                        Редагувати профіль
                    </a>
                    {{-- В адміністратора сторінки гонщика немає --}}
                    @unless ($user->isAdmin())
                        <a href="{{ route('racers.show', $user) }}"
                           class="inline-block rounded-md border border-red-800 px-3 py-1.5 text-xs font-semibold text-red-300 hover:bg-red-950">
                            Моя сторінка гонщика
                        </a>
                    @endunless
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5 lg:col-span-2">
            <p class="text-sm text-zinc-400">Найближчий заїзд</p>

            @if ($next)
                <a href="{{ route('items.show', $next->item) }}" class="mt-1 block text-xl font-bold hover:text-red-400">
                    {{ $next->item->title }}
                </a>
                <p class="mt-1 text-sm text-zinc-400">
                    {{ $next->item->category->name }} · {{ $next->item->starts_at->format('d.m.Y, H:i') }} ·
                    {{-- Скільки лишилося до старту українською: «за 10 днів». Тижні пропускаємо, щоб не округлювало. --}}
                    <span class="font-semibold text-green-400">{{ $next->item->starts_at->locale('uk')->diffForHumans(['skip' => 'week']) }}</span>
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-zinc-400">Допуск:</span>
                    <x-status-badge :status="$next->admission" />
                </div>
            @else
                <p class="mt-1 text-zinc-300">Ви поки не записані на жоден майбутній заїзд.</p>
                <a href="{{ route('items.index') }}"
                   class="mt-3 inline-block rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                    Обрати заїзд
                </a>
            @endif

            <div class="mt-4 flex flex-wrap gap-x-8 gap-y-2 border-t border-zinc-800 pt-4 text-sm text-zinc-400">
                <p>Активних заявок: <span class="font-semibold text-zinc-100">{{ $applications->where('status', 'active')->count() }}</span></p>
                <p>Усього заявок: <span class="font-semibold text-zinc-100">{{ $applications->count() }}</span></p>
            </div>
        </div>
    </div>

    @if ($applications->isEmpty())
        <div class="mt-10 rounded-xl border border-dashed border-zinc-700 p-10 text-center text-zinc-400">
            Ви ще не подали жодної заявки.
            <a href="{{ route('items.index') }}" class="mt-3 block font-semibold text-red-400 hover:text-red-300">
                Обрати заїзд у каталозі →
            </a>
        </div>
    @else
        <h2 class="mt-10 text-2xl font-bold">Майбутні заїзди</h2>

        @if ($upcoming->isEmpty())
            <p class="mt-2 text-zinc-400">Активних заявок на майбутні заїзди немає.</p>
        @else
            @include('cabinet._applications', ['applications' => $upcoming])
        @endif

        @if ($history->isNotEmpty())
            <h2 class="mt-10 text-2xl font-bold">Історія</h2>
            <p class="mt-1 text-sm text-zinc-400">Скасовані й відхилені заявки, заїзди, які вже розпочалися, і заїзди в архіві.</p>
            @include('cabinet._applications', ['applications' => $history])
        @endif
    @endif

    <section class="mt-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-2xl font-bold">Мої результати</h2>
            @if ($results->isNotEmpty())
                <p class="text-sm text-zinc-400">
                    Усього очок: <span class="text-lg font-bold text-zinc-100">{{ $results->sum('points') }}</span>
                    · <a href="{{ route('leaderboard') }}" class="text-red-400 hover:text-red-300">рейтинг →</a>
                </p>
            @endif
        </div>

        @if ($results->isEmpty())
            <p class="mt-2 text-zinc-400">Результати з'являться тут, коли адміністратор внесе їх після завершення заїзду.</p>
        @else
            <x-racer-results :results="$results" class="mt-4" />
        @endif
    </section>
@endsection
