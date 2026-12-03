@extends('layouts.app')

@section('title', 'Новий заїзд · Адмінпанель · GridSlot')

@section('content')
    <x-admin.nav />

    <h1 class="text-3xl font-bold">Новий заїзд</h1>
    <p class="mt-2 text-zinc-400">Після збереження заїзд стане чернеткою. Опублікувати його можна в таблиці заїздів або на сторінці заїзду.</p>

    {{-- multipart/form-data потрібен, щоб разом із полями надіслати файл. novalidate вимикає підказки браузера: дані перевіряє сервер. --}}
    <form method="POST" action="{{ route('admin.items.store') }}" enctype="multipart/form-data" novalidate
          class="mt-6 rounded-xl border border-zinc-800 bg-zinc-900 p-6">
        @csrf

        @include('admin.items._form')

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.items.index') }}"
               class="rounded-md border border-zinc-700 px-4 py-2 text-sm font-semibold hover:bg-zinc-800">Скасувати</a>
            <button type="submit"
                    class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                Створити заїзд
            </button>
        </div>
    </form>
@endsection
