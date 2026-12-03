@extends('layouts.app')

@section('title', 'Редагування: ' . $item->title . ' · GridSlot')

@section('content')
    <x-admin.nav />

    <a href="{{ route('admin.items.show', $item) }}" class="text-sm text-zinc-400 hover:text-white">← До заїзду</a>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <h1 class="text-3xl font-bold">Редагування заїзду</h1>
        <x-status-badge :status="$item->status" />
    </div>
    <p class="mt-2 text-zinc-400">Статус тут не змінюється, для цього є кнопки «Опублікувати» і «В архів».</p>

    {{-- HTML-форма вміє лише GET і POST, тому PUT передаємо прихованим полем через @method --}}
    <form method="POST" action="{{ route('admin.items.update', $item) }}" enctype="multipart/form-data" novalidate
          class="mt-6 rounded-xl border border-zinc-800 bg-zinc-900 p-6">
        @csrf
        @method('PUT')

        @include('admin.items._form')

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.items.show', $item) }}"
               class="rounded-md border border-zinc-700 px-4 py-2 text-sm font-semibold hover:bg-zinc-800">Скасувати</a>
            <button type="submit"
                    class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                Зберегти зміни
            </button>
        </div>
    </form>
@endsection
