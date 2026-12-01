@extends('layouts.app')

@section('title', 'Сторінку не знайдено · GridSlot')

@section('content')
    <div class="mx-auto max-w-lg py-16 text-center">
        <p class="text-6xl font-extrabold text-red-500">404</p>
        <h1 class="mt-4 text-2xl font-bold">Сторінку не знайдено</h1>
        <p class="mt-2 text-zinc-400">Можливо, заїзд видалено або в адресі помилка.</p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/items') }}"
               class="rounded-md bg-red-600 px-5 py-2 text-sm font-semibold text-white hover:bg-red-500">
                До каталогу
            </a>
            <a href="{{ url('/') }}"
               class="rounded-md border border-zinc-700 px-5 py-2 text-sm font-semibold hover:bg-zinc-800">
                На головну
            </a>
        </div>
    </div>
@endsection