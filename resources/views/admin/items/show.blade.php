@extends('layouts.app')

@section('title', $item->title . ' · Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    <a href="{{ route('admin.items.index') }}" class="text-sm text-zinc-400 hover:text-white">← Усі заїзди</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <x-status-badge :status="$item->status" />
                <span class="text-sm font-semibold uppercase tracking-wide text-red-400">{{ $item->category->name }}</span>
            </div>
            <h1 class="mt-2 text-3xl font-bold">{{ $item->title }}</h1>
        </div>

        <x-admin.item-actions :item="$item" class="flex-wrap" />
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->title }}"
                     class="h-64 w-full rounded-xl object-cover">
            @else
                <div class="flex h-64 items-center justify-center rounded-xl bg-linear-to-br from-red-700 to-zinc-900 text-2xl font-bold text-white/80">
                    {{ $item->category->name }}
                </div>
            @endif

            <p class="mt-6 whitespace-pre-line leading-relaxed text-zinc-300">{{ $item->description }}</p>
        </div>

        <aside class="space-y-6">
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                <h2 class="text-lg font-semibold">Дані заїзду</h2>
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
                    <div class="flex justify-between gap-4 border-t border-zinc-800 pt-3">
                        <dt class="text-zinc-500">Автор</dt>
                        <dd class="text-right">{{ $item->author->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Створено</dt>
                        <dd>{{ $item->created_at->format('d.m.Y, H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-zinc-500">Змінено</dt>
                        <dd>{{ $item->updated_at->format('d.m.Y, H:i') }}</dd>
                    </div>
                </dl>
            </div>

            @if ($applications->isNotEmpty())
                <p class="rounded-xl border border-zinc-800 bg-zinc-900 p-4 text-sm text-zinc-400">
                    На цей заїзд уже подавали заявки, тому видалити його не можна. Його можна лише перенести в архів.
                </p>
            @endif

            {{-- Чернетку гонщики не бачать, тож посилання на публічну сторінку тільки для інших статусів --}}
            @if ($item->status !== 'draft')
                <a href="{{ route('items.show', $item) }}" class="block text-sm text-red-400 hover:text-red-300">
                    Сторінка заїзду в каталозі →
                </a>
            @endif
        </aside>
    </div>

    @php
        // Підсумок допуску. На розгляді й допущені рахуємо лише серед активних заявок (вони займають місця).
        $pendingCount = $applications->where('status', 'active')->where('admission', 'pending')->count();
        $admittedCount = $applications->where('status', 'active')->where('admission', 'admitted')->count();
        $rejectedCount = $applications->where('admission', 'rejected')->count();

        // Рішення можна приймати, поки заїзд опублікований і не почався. Кнопки лише для зручності:
        // Admin\ApplicationController перевіряє ці самі умови ще раз.
        $canDecide = $item->status === 'published' && $item->starts_at->isFuture();
    @endphp

    <section class="mt-12">
        <h2 class="text-2xl font-bold">Заявки на заїзд</h2>
        <p class="mt-1 text-sm text-zinc-400">
            Активних: {{ $applications->where('status', 'active')->count() }},
            скасованих: {{ $applications->where('status', 'cancelled')->count() }}.
        </p>

        <div class="mt-3 flex flex-wrap gap-2 text-sm">
            <span class="rounded-md border border-sky-800 bg-sky-950 px-3 py-1 text-sky-300">На розгляді: <b>{{ $pendingCount }}</b></span>
            <span class="rounded-md border border-green-800 bg-green-950 px-3 py-1 text-green-300">Допущено: <b>{{ $admittedCount }}</b></span>
            <span class="rounded-md border border-red-900 bg-red-950 px-3 py-1 text-red-300">Відхилено: <b>{{ $rejectedCount }}</b></span>
        </div>

        @unless ($canDecide)
            <p class="mt-3 text-sm text-zinc-500">
                {{ $item->status === 'archived' ? 'Заїзд в архіві' : ($item->status === 'draft' ? 'Заїзд ще не опублікований' : 'Заїзд уже розпочався') }},
                рішення про допуск більше не приймаються.
            </p>
        @endunless

        {{-- Форм відхилення в таблиці багато, тому помилку поля причини показуємо один раз над таблицею --}}
        @error('reason')
            <p class="mt-3 rounded-md border border-red-800 bg-red-950 px-4 py-2 text-sm text-red-300">{{ $message }}</p>
        @enderror

        @if ($applications->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-zinc-700 p-8 text-center text-zinc-400">
                На цей заїзд ще ніхто не подав заявку.
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
                <table class="w-full min-w-4xl text-left text-sm">
                    <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">№</th>
                            <th class="px-4 py-3 font-medium">Гонщик</th>
                            <th class="px-4 py-3 font-medium">Подано</th>
                            <th class="px-4 py-3 font-medium">Статус</th>
                            <th class="px-4 py-3 font-medium">Допуск</th>
                            <th class="px-4 py-3 text-right font-medium">Рішення</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @foreach ($applications as $application)
                            <tr class="align-top">
                                <td class="px-4 py-3 text-zinc-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium">{{ $application->user->name }}</p>
                                    <p class="text-xs text-zinc-400">{{ $application->user->email }}</p>
                                    {{-- Досвід гонщика: допуски в заїздах, які вже закінчилися --}}
                                    <p class="mt-1 text-xs text-zinc-500">
                                        Завершених заїздів з допуском: <span class="font-semibold text-zinc-300">{{ $application->user->finished_races_count }}</span>
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $application->created_at->format('d.m.Y, H:i') }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$application->status" /></td>
                                <td class="px-4 py-3">
                                    @if ($application->status === 'cancelled' && ! $application->isRejected())
                                        {{-- Гонщик скасував заявку сам: допуск уже не має значення --}}
                                        <span class="text-zinc-600">—</span>
                                    @else
                                        <x-status-badge :status="$application->admission" />
                                        @if ($application->isRejected())
                                            <p class="mt-1 max-w-56 text-xs text-zinc-400">{{ $application->admission_note ?? 'Причину не вказано.' }}</p>
                                        @endif
                                        @if ($application->admission_decided_at)
                                            <p class="mt-1 text-xs text-zinc-500">Рішення: {{ $application->admission_decided_at->format('d.m.Y, H:i') }}</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($canDecide && $application->status === 'active')
                                        <div class="flex flex-wrap items-start justify-end gap-2">
                                            @if ($application->isPending())
                                                <form method="POST" action="{{ route('admin.applications.admit', $application) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="whitespace-nowrap rounded-md border border-green-700 px-3 py-1.5 text-xs font-semibold text-green-300 hover:bg-green-950">
                                                        Допустити
                                                    </button>
                                                </form>
                                            @endif

                                            {{-- Відхилити можна і заявку на розгляді, і вже допущену. Причина необов'язкова. --}}
                                            <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="flex gap-2"
                                                  data-confirm="Відхилити заявку гонщика «{{ $application->user->name }}»? Місце звільниться, подати заявку на цей заїзд знову він не зможе.">
                                                @csrf
                                                @method('PATCH')
                                                <input type="text" name="reason" maxlength="255" placeholder="Причина (необов'язково)"
                                                       aria-label="Причина відхилення"
                                                       class="w-44 rounded-md border border-zinc-700 bg-zinc-950 px-2 py-1.5 text-xs placeholder:text-zinc-600 focus:border-red-600 focus:outline-none">
                                                <button type="submit"
                                                        class="whitespace-nowrap rounded-md border border-red-800 px-3 py-1.5 text-xs font-semibold text-red-400 hover:bg-red-950">
                                                    Відхилити
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <p class="text-right text-zinc-600">—</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
