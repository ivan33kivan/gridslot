@extends('layouts.app')

@section('title', 'Реєстрація · GridSlot')

@section('content')
    @php
        $field = fn (string $name) => 'mt-1 w-full rounded-md border bg-zinc-950 px-3 py-2 text-sm focus:outline-none '
            . ($errors->has($name) ? 'border-red-500' : 'border-zinc-700 focus:border-red-500');
    @endphp

    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold">Реєстрація</h1>
        <p class="mt-2 text-zinc-400">Створіть обліковий запис гонщика, щоб записуватися на заїзди.</p>

        {{-- Поля ролі у формі немає: кожен новий користувач отримує роль user --}}
        <form method="POST" action="{{ route('register') }}" novalidate
              class="mt-6 space-y-5 rounded-xl border border-zinc-800 bg-zinc-900 p-6">
            @csrf

            <div>
                <label for="name" class="block text-sm text-zinc-300">Ім'я</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" autofocus
                       class="{{ $field('name') }}">
                @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm text-zinc-300">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                       class="{{ $field('email') }}">
                @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm text-zinc-300">Пароль</label>
                <input type="password" id="password" name="password" autocomplete="new-password"
                       class="{{ $field('password') }}">
                <p class="mt-1 text-xs text-zinc-500">Щонайменше 8 символів.</p>
                @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm text-zinc-300">Повторіть пароль</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                       class="{{ $field('password') }}">
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                Зареєструватися
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-zinc-400">
            Уже маєте обліковий запис?
            <a href="{{ route('login') }}" class="text-red-400 hover:text-red-300">Увійти</a>
        </p>
    </div>
@endsection
