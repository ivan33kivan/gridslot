@extends('layouts.app')

@section('title', 'Вхід · GridSlot')

@section('content')
    @php
        // Поле з помилкою отримує червону рамку
        $field = fn (string $name) => 'mt-1 w-full rounded-md border bg-zinc-950 px-3 py-2 text-sm focus:outline-none '
            . ($errors->has($name) ? 'border-red-500' : 'border-zinc-700 focus:border-red-500');
    @endphp

    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold">Вхід</h1>
        <p class="mt-2 text-zinc-400">Увійдіть, щоб подавати заявки на заїзди.</p>

        <form method="POST" action="{{ route('login') }}" novalidate
              class="mt-6 space-y-5 rounded-xl border border-zinc-800 bg-zinc-900 p-6">
            @csrf

            <div>
                <label for="email" class="block text-sm text-zinc-300">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" autofocus
                       class="{{ $field('email') }}">
                @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm text-zinc-300">Пароль</label>
                <input type="password" id="password" name="password" autocomplete="current-password"
                       class="{{ $field('password') }}">
                @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-zinc-300">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-red-600">
                Запам'ятати мене
            </label>

            <button type="submit"
                    class="w-full rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                Увійти
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-zinc-400">
            Ще немає облікового запису?
            <a href="{{ route('register') }}" class="text-red-400 hover:text-red-300">Зареєструватися</a>
        </p>
    </div>
@endsection
