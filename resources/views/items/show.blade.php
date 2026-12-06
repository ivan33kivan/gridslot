@extends('layouts.app')

@section('title', $item->title . ' · GridSlot')

@section('content')
    <a href="{{ url('/items') }}" class="text-sm text-zinc-400 hover:text-white">← До каталогу</a>

    <div class="mt-4 grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->title }}"
                     class="h-72 w-full rounded-xl object-cover">
            @else
                <div class="flex h-72 items-center justify-center rounded-xl bg-linear-to-br from-red-700 to-zinc-900 text-2xl font-bold text-white/80">
                    {{ $item->category->name }}
                </div>
            @endif

            <p class="mt-6 text-sm font-semibold uppercase tracking-wide text-red-400">{{ $item->category->name }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ $item->title }}</h1>

            {{-- whitespace-pre-line зберігає переноси рядків з опису --}}
            <p class="mt-4 whitespace-pre-line leading-relaxed text-zinc-300">{{ $item->description }}</p>

            {{-- Результати показуємо лише для заїзду, який уже закінчився --}}
            @if ($item->ends_at->isPast())
                <section class="mt-10">
                    <h2 class="text-2xl font-bold">Результати</h2>

                    @if ($results->isEmpty())
                        <p class="mt-2 text-zinc-400">Результати цього заїзду ще не внесені.</p>
                    @else
                        <p class="mt-1 text-sm text-zinc-400">
                            Очки за системою Формули-1. Найшвидше коло виділене.
                            <a href="{{ route('leaderboard') }}" class="text-red-400 hover:text-red-300">Загальний рейтинг →</a>
                        </p>
                        <x-results-table :results="$results" class="mt-4" />
                    @endif
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <h2 class="text-lg font-semibold">Інформація</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Початок</dt>
                        <dd>{{ $item->starts_at->format('d.m.Y, H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Завершення</dt>
                        <dd>{{ $item->ends_at->format('d.m.Y, H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Місць усього</dt>
                        <dd>{{ $item->capacity }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Активних заявок</dt>
                        <dd>{{ $item->active_count }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Вільних місць</dt>
                        <dd @class(['font-semibold', 'text-red-400' => $item->free_places < 1, 'text-green-400' => $item->free_places > 0])>
                            {{ $item->free_places }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <h2 class="text-lg font-semibold">Участь у заїзді</h2>

                {{-- Кнопки тут лише для зручності: усі ці умови ще раз перевіряє ApplicationController на сервері --}}
                @if ($application?->status === 'active')
                    {{-- Користувач уже записаний: замість подання показуємо скасування --}}
                    <p class="mt-3 text-sm font-semibold text-green-400">Ви записані на цей заїзд.</p>

                    {{-- Стан допуску: рішення адміністратора по цій заявці --}}
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-zinc-400">Допуск:</span>
                        <x-status-badge :status="$application->admission" />
                    </div>
                    <p class="mt-2 text-sm text-zinc-400">
                        @if ($application->isAdmitted())
                            Адміністратор допустив вас до заїзду.
                        @elseif ($item->status !== 'published' || $item->starts_at->isPast())
                            Рішення про допуск так і не прийняли.
                        @else
                            Місце за вами вже закріплене. Адміністратор ще розглядає заявку.
                        @endif
                    </p>

                    @if ($item->status === 'archived')
                        <p class="mt-2 text-sm text-zinc-400">Заїзд в архіві, заявку на нього вже не можна скасувати.</p>
                    @elseif ($item->starts_at->isPast())
                        <p class="mt-2 text-sm text-zinc-400">Заїзд уже розпочався, скасувати заявку не можна.</p>
                    @else
                        <form method="POST" action="{{ route('applications.cancel', $application) }}" class="mt-4"
                              data-confirm="Скасувати заявку на заїзд «{{ $item->title }}»?">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="w-full rounded-md border border-red-800 px-4 py-2 text-sm font-semibold text-red-400 hover:bg-red-950">
                                Скасувати заявку
                            </button>
                        </form>
                    @endif
                @elseif ($application?->isRejected())
                    {{-- Після відхилення подати заявку знову не можна, тому кнопки подання немає --}}
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-zinc-400">Допуск:</span>
                        <x-status-badge status="rejected" />
                    </div>
                    <p class="mt-2 text-sm text-red-300">Адміністратор відхилив вашу заявку на цей заїзд.</p>
                    <p class="mt-1 text-sm text-zinc-400">Причина: {{ $application->admission_note ?? 'не вказана.' }}</p>
                @elseif ($item->status === 'archived')
                    <p class="mt-3 text-sm text-zinc-400">Заїзд в архіві, заявки на нього не приймаються.</p>
                @elseif ($item->status === 'draft')
                    {{-- Чернетку відкриває тільки адміністратор --}}
                    <p class="mt-3 text-sm text-zinc-400">Це чернетка. Заявки відкриються після публікації.</p>
                @elseif ($item->starts_at->isPast())
                    <p class="mt-3 text-sm text-zinc-400">Заїзд уже розпочався, заявки не приймаються.</p>
                @elseif ($item->free_places < 1)
                    <p class="mt-3 text-sm text-red-400">Усі місця зайняті, подати заявку неможливо.</p>
                @else
                    @guest
                        <p class="mt-3 text-sm text-zinc-400">Щоб подати заявку, увійдіть або зареєструйтеся. Після входу ви повернетеся на цю сторінку.</p>
                    @endguest
                    @if ($application?->status === 'cancelled')
                        <p class="mt-3 text-sm text-zinc-400">Ви скасовували заявку на цей заїзд. Її можна подати знову.</p>
                    @endif

                    {{-- Гість теж бачить кнопку: сервер (middleware auth) відправить його на вхід, а потім назад сюди --}}
                    <form method="POST" action="{{ route('applications.store', $item) }}" class="mt-4">
                        @csrf
                        <button type="submit"
                                class="w-full rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                            Подати заявку
                        </button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
@endsection