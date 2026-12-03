@extends('layouts.app')

@section('title', 'Доступ заборонено · GridSlot')

@section('content')
    <div class="mx-auto max-w-lg py-16 text-center">
        <p class="text-6xl font-extrabold text-red-500">403</p>
        <h1 class="mt-4 text-2xl font-bold">Доступ заборонено</h1>
        {{-- Текст, переданий в abort(403, '...'), або загальний --}}
        <p class="mt-2 text-zinc-400">{{ $exception->getMessage() ?: 'У вас немає прав на цю дію.' }}</p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}"
               class="rounded-md bg-red-600 px-5 py-2 text-sm font-semibold text-white hover:bg-red-500">
                На головну
            </a>
            <a href="{{ url('/items') }}"
               class="rounded-md border border-zinc-700 px-5 py-2 text-sm font-semibold hover:bg-zinc-800">
                До каталогу
            </a>
        </div>
    </div>
@endsection
