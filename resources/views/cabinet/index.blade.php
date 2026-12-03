@extends('layouts.app')

@section('title', 'Особистий кабінет · GridSlot')

@section('content')
    <h1 class="text-3xl font-bold">Особистий кабінет</h1>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
            <p class="text-sm text-zinc-500">Ім'я</p>
            <p class="mt-1 font-semibold">{{ $user->name }}</p>
        </div>
        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
            <p class="text-sm text-zinc-500">Email</p>
            <p class="mt-1 break-all font-semibold">{{ $user->email }}</p>
        </div>
        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
            <p class="text-sm text-zinc-500">Активних заявок</p>
            <p class="mt-1 font-semibold">{{ $applications->where('status', 'active')->count() }}</p>
        </div>
    </div>

    <h2 class="mt-10 text-2xl font-bold">Мої заявки</h2>

    @if ($applications->isEmpty())
        <div class="mt-4 rounded-xl border border-dashed border-zinc-700 p-10 text-center text-zinc-400">
            Ви ще не подали жодної заявки.
            <a href="{{ route('items.index') }}" class="mt-3 block font-semibold text-red-400 hover:text-red-300">
                Обрати заїзд у каталозі →
            </a>
        </div>
    @else
        {{-- На вузькому екрані таблицю можна гортати вбік --}}
        <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
            <table class="w-full min-w-2xl text-left text-sm">
                <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Заїзд</th>
                        <th class="px-4 py-3 font-medium">Старт</th>
                        <th class="px-4 py-3 font-medium">Дата подання</th>
                        <th class="px-4 py-3 font-medium">Статус</th>
                        <th class="px-4 py-3 text-right font-medium">Дія</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800">
                    @foreach ($applications as $application)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('items.show', $application->item) }}" class="font-medium hover:text-red-400">
                                    {{ $application->item->title }}
                                </a>
                                <p class="text-xs text-zinc-500">{{ $application->item->category->name }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $application->item->starts_at->format('d.m.Y, H:i') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-zinc-400">{{ $application->created_at->format('d.m.Y, H:i') }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$application->status" /></td>
                            <td class="px-4 py-3 text-right">
                                {{-- Скасувати можна лише активну заявку і лише до старту. Сервер перевіряє це ще раз. --}}
                                @if ($application->status === 'active' && $application->item->starts_at->isFuture())
                                    <form method="POST" action="{{ route('applications.cancel', $application) }}"
                                          data-confirm="Скасувати заявку на заїзд «{{ $application->item->title }}»?">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="whitespace-nowrap rounded-md border border-red-800 px-3 py-1.5 text-xs font-semibold text-red-400 hover:bg-red-950">
                                            Скасувати
                                        </button>
                                    </form>
                                @elseif ($application->status === 'active')
                                    <span class="text-xs text-zinc-500">Заїзд розпочався</span>
                                @else
                                    <span class="text-zinc-600">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
