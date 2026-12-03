@extends('layouts.app')

@section('title', $item->title . ' · GridSlot')

@section('content')
    <a href="{{ url('/items') }}" class="text-sm text-zinc-400 hover:text-white">← До каталогу</a>

    <div class="mt-4 grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($item->image_path)
                <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}"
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

                @if ($item->status === 'archived')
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
                        <p class="mt-3 text-sm text-zinc-400">Щоб подати заявку, увійдіть або зареєструйтеся.</p>
                        <a href="{{ url('/login') }}"
                           class="mt-4 block rounded-md bg-red-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-red-500">
                            Увійти
                        </a>
                    @else
                        <form method="POST" action="{{ url('/items/' . $item->id . '/apply') }}" class="mt-4">
                            @csrf
                            <button type="submit"
                                    class="w-full rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                                Подати заявку
                            </button>
                        </form>
                    @endguest
                @endif
            </div>
        </aside>
    </div>
@endsection