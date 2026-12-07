@extends('layouts.app')

@section('title', $user->name . ' · Гонщик · GridSlot')

@section('content')
    {{-- Приховану сторінку бачать лише власник і адміністратор: нагадуємо їм про це --}}
    @unless ($user->profile_public)
        <div class="mb-6 rounded-xl border border-amber-700 bg-amber-950 px-5 py-3 text-sm text-amber-200">
            @if (auth()->user()?->is($user))
                Сторінка прихована: її бачите лише ви та адміністратор. Відкрити її для всіх можна в
                <a href="{{ route('profile.edit') }}" class="font-semibold underline">налаштуваннях профілю</a>.
            @else
                Гонщик приховав свою сторінку. Ви бачите її як адміністратор.
            @endif
        </div>
    @endunless

    {{-- Шапка: аватарка, ім'я, номер, місто, авто, вік (лише якщо гонщик дозволив) --}}
    <section class="flex flex-wrap items-center gap-6 rounded-2xl border border-zinc-800 bg-zinc-900 p-6">
        <x-avatar :user="$user" size="lg" />

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-baseline gap-x-3">
                <h1 class="text-3xl font-bold">{{ $user->name }}</h1>
                @if ($user->racing_number)
                    <span class="font-mono text-3xl font-extrabold text-red-500">#{{ $user->racing_number }}</span>
                @endif
            </div>

            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-zinc-400">
                @if ($user->city)
                    <span>{{ $user->city }}</span>
                @endif
                @if ($user->vehicle)
                    <span>{{ $user->vehicle }}</span>
                @endif
                @if ($user->show_age && $user->age !== null)
                    <span>{{ $user->age }} р.</span>
                @endif
                <span>У спільноті з {{ $user->member_since }}</span>
            </p>

            @if ($user->bio)
                {{-- {{ }} екранує HTML, whitespace-pre-line зберігає переноси рядків --}}
                <p class="mt-4 max-w-3xl whitespace-pre-line leading-relaxed text-zinc-300">{{ $user->bio }}</p>
            @endif
        </div>
    </section>

    {{-- Статистика з таблиці результатів: сезон рейтингу (останній із результатами) і весь час --}}
    <section class="mt-8 grid gap-4 lg:grid-cols-2">
        @foreach ([['Сезон ' . $season, $stats['season']], ['За весь час', $stats['all']]] as [$label, $row])
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-400">{{ $label }}</h2>
                <dl class="mt-3 grid grid-cols-4 gap-3 text-center">
                    @foreach ([['Заїздів', $row->races], ['Перемог', $row->wins], ['Подіумів', $row->podiums], ['Очок', $row->points]] as [$name, $value])
                        <div>
                            <dd class="text-3xl font-extrabold">{{ $value }}</dd>
                            <dt class="mt-1 text-xs text-zinc-500">{{ $name }}</dt>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endforeach
    </section>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
            <p class="text-sm text-zinc-400">Найкраще місце</p>
            <p class="mt-1 text-2xl font-bold">{{ $bestPosition ? $bestPosition . ' місце' : '—' }}</p>
        </div>
        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
            <p class="text-sm text-zinc-400">Улюблена категорія</p>
            <p class="mt-1 text-2xl font-bold">{{ $favoriteCategory ?? '—' }}</p>
        </div>
    </div>

    {{-- Досягнення рахує App\Support\Achievements. Отримані кольорові, решта сірі з підказкою. --}}
    <section class="mt-10">
        <h2 class="text-2xl font-bold">Досягнення</h2>
        <p class="mt-1 text-sm text-zinc-400">Отримано {{ $achievements->where('earned', true)->count() }} з {{ $achievements->count() }}.</p>

        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($achievements as $achievement)
                <li @class([
                        'rounded-xl border p-4',
                        'border-amber-600/70 bg-amber-950/60' => $achievement->earned,
                        'border-zinc-800 bg-zinc-900 opacity-60' => ! $achievement->earned,
                    ])
                    title="{{ $achievement->earned ? 'Отримано' : 'Щоб отримати: ' . $achievement->hint }}">
                    <p class="flex items-center gap-2 font-semibold">
                        <span @class([
                            'inline-block h-3 w-3 rounded-full',
                            'bg-amber-400' => $achievement->earned,
                            'border border-zinc-600' => ! $achievement->earned,
                        ])></span>
                        <span @class(['text-amber-200' => $achievement->earned, 'text-zinc-400' => ! $achievement->earned])>{{ $achievement->title }}</span>
                    </p>
                    <p class="mt-1 text-xs {{ $achievement->earned ? 'text-amber-300/80' : 'text-zinc-500' }}">
                        {{ $achievement->earned ? 'Отримано' : $achievement->hint }}
                    </p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-10">
        <h2 class="text-2xl font-bold">Історія результатів</h2>

        @if ($results->isEmpty())
            <p class="mt-2 text-zinc-400">Гонщик ще не має результатів у завершених заїздах.</p>
        @else
            <x-racer-results :results="$results" class="mt-4" />
        @endif
    </section>
@endsection
