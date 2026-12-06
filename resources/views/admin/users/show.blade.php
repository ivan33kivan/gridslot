@extends('layouts.app')

@section('title', $user->name . ' · Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    {{-- Повертаємо туди, звідки прийшли (зазвичай сторінка заїзду). Без адреси повернення ведемо на огляд адмінки. --}}
    <a href="{{ url()->previous(route('admin.dashboard')) }}" class="text-sm text-zinc-400 hover:text-white">← Назад</a>

    <div class="mt-4 flex flex-wrap items-center gap-5 rounded-xl border border-zinc-800 bg-zinc-900 p-5">
        <x-avatar :user="$user" size="lg" />
        <div class="min-w-0">
            <p class="text-sm font-semibold uppercase tracking-wide text-red-400">
                {{ $user->isAdmin() ? 'Адміністратор' : 'Гонщик' }}
            </p>
            <h1 class="mt-1 text-3xl font-bold">{{ $user->name }}</h1>
            <p class="mt-1 break-all text-zinc-400">{{ $user->email }}</p>
            <p class="mt-1 text-sm text-zinc-500">
                У GridSlot з {{ $user->created_at->format('d.m.Y') }} · усього заявок: {{ $user->applications_count }}
            </p>

            {{-- Профіль гонщика. Адміністратор бачить дату народження і вік завжди. --}}
            @unless ($user->isAdmin())
                <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    <div><dt class="inline text-zinc-500">Номер:</dt> <dd class="inline font-mono font-semibold text-red-400">{{ $user->racing_number ? '#' . $user->racing_number : '—' }}</dd></div>
                    <div>
                        <dt class="inline text-zinc-500">Вік:</dt>
                        <dd class="inline">
                            {{ $user->birth_date ? $user->age . ' р. (' . $user->birth_date->format('d.m.Y') . ')' : 'не вказано' }}
                            @if ($user->birth_date && ! $user->show_age)
                                <span class="text-xs text-zinc-500">· прихований на сторінці</span>
                            @endif
                        </dd>
                    </div>
                    <div><dt class="inline text-zinc-500">Місто:</dt> <dd class="inline">{{ $user->city ?? '—' }}</dd></div>
                    <div><dt class="inline text-zinc-500">Авто:</dt> <dd class="inline">{{ $user->vehicle ?? '—' }}</dd></div>
                </dl>
                <a href="{{ route('racers.show', $user) }}" class="mt-3 inline-block text-sm font-semibold text-red-400 hover:text-red-300">
                    Сторінка гонщика{{ $user->profile_public ? '' : ' (прихована від інших)' }} →
                </a>
            @endunless
        </div>
    </div>

    @php
        $cards = [
            ['Завершених заїздів з допуском', $user->finished_races_count, 'досвід у GridSlot'],
            ['Записаний на майбутні', $user->upcoming_count, 'активні заявки, старт попереду'],
            ['Скасував сам', $user->self_cancelled_count, 'заявки, які гонщик скасував'],
            ['Відхилено', $user->rejected_count, 'рішення адміністратора'],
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

    <section class="mt-10">
        <h2 class="text-2xl font-bold">Результати</h2>

        @if ($results->isEmpty())
            <p class="mt-2 text-zinc-400">Результатів у завершених заїздах поки немає.</p>
        @else
            <p class="mt-1 text-sm text-zinc-400">Пізніші заїзди першими. Назва веде на сторінку заїзду в адмінці.</p>
            <x-racer-results :results="$results" item-route="admin.items.show" class="mt-4" />
        @endif
    </section>

    <section class="mt-10">
        <h2 class="text-2xl font-bold">Заявки гонщика</h2>
        <p class="mt-1 text-sm text-zinc-400">Пізніші заїзди першими. Рішення про допуск приймається на сторінці заїзду.</p>

        @if ($applications->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-zinc-700 p-8 text-center text-zinc-400">
                Гонщик ще не подавав заявок.
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
                <table class="w-full min-w-3xl text-left text-sm">
                    <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                        <tr>
                            <th class="px-4 py-3 font-medium">Заїзд</th>
                            <th class="px-4 py-3 font-medium">Старт</th>
                            <th class="px-4 py-3 font-medium">Подано</th>
                            <th class="px-4 py-3 font-medium">Статус</th>
                            <th class="px-4 py-3 font-medium">Допуск</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @foreach ($applications as $application)
                            @php
                                $item = $application->item;
                            @endphp
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.items.show', $item) }}" class="font-medium hover:text-red-400">{{ $item->title }}</a>
                                    <p class="text-xs text-zinc-500">
                                        {{ $item->category->name }}
                                        @if ($item->status === 'archived')
                                            · заїзд в архіві
                                        @elseif ($item->ends_at->isPast())
                                            · заїзд завершився
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->starts_at->format('d.m.Y, H:i') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-zinc-400">{{ $application->created_at->format('d.m.Y, H:i') }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$application->status" /></td>
                                <td class="px-4 py-3"><x-admission :application="$application" with-date /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
