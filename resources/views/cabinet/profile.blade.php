@extends('layouts.app')

@section('title', 'Налаштування профілю · GridSlot')

@section('content')
    @php
        // Поле з помилкою отримує червону рамку
        $field = fn (string $name) => 'mt-1 w-full rounded-md border bg-zinc-950 px-3 py-2 text-sm focus:outline-none '
            . ($errors->has($name) ? 'border-red-500' : 'border-zinc-700 focus:border-red-500');
        $error = 'mt-1 text-sm text-red-400';
        $button = 'rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500';
    @endphp

    <a href="{{ route('cabinet') }}" class="text-sm text-zinc-400 hover:text-white">← До кабінету</a>
    <h1 class="mt-4 text-3xl font-bold">Налаштування профілю</h1>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-zinc-800 bg-zinc-900 p-6">
            <h2 class="text-lg font-semibold">Особисті дані</h2>

            <div class="mt-4 flex flex-wrap items-center gap-4">
                <x-avatar :user="$user" size="lg" />
                {{-- Тут з'явиться нова аватарка, щойно вибрати файл (скрипт з app.js) --}}
                <img id="avatar-preview" alt="Нова аватарка" class="hidden h-20 w-20 rounded-full object-cover ring-2 ring-red-600">

                @if ($user->avatar_url)
                    {{-- Окрема форма: HTML не дозволяє вкладати одну форму в іншу --}}
                    <form method="POST" action="{{ route('profile.avatar.destroy') }}" data-confirm="Прибрати аватарку?">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="rounded-md border border-zinc-700 px-3 py-1.5 text-xs font-semibold hover:bg-zinc-800">
                            Прибрати аватарку
                        </button>
                    </form>
                @endif
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="avatar" class="block text-sm text-zinc-300">Нова аватарка</label>
                    <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-preview="avatar-preview"
                           class="mt-1 block w-full text-sm text-zinc-400 file:mr-4 file:rounded-md file:border-0 file:bg-zinc-800 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-zinc-200 hover:file:bg-zinc-700">
                    <p class="mt-1 text-xs text-zinc-500">JPEG, PNG або WebP, до 2 МБ. Найкраще виглядає квадратне фото.</p>
                    @error('avatar') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="block text-sm text-zinc-300">Ім'я</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name"
                           class="{{ $field('name') }}">
                    @error('name') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm text-zinc-300">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email"
                           class="{{ $field('email') }}">
                    <p class="mt-1 text-xs text-zinc-500">З цим email ви входите на сайт.</p>
                    @error('email') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="{{ $button }}">Зберегти</button>
            </form>
        </section>

        <section class="rounded-xl border border-zinc-800 bg-zinc-900 p-6">
            <h2 class="text-lg font-semibold">Зміна пароля</h2>
            <p class="mt-1 text-sm text-zinc-400">Для зміни потрібен поточний пароль.</p>

            <form method="POST" action="{{ route('profile.password') }}" novalidate class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm text-zinc-300">Поточний пароль</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                           class="{{ $field('current_password') }}">
                    @error('current_password') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm text-zinc-300">Новий пароль</label>
                    <input type="password" id="password" name="password" autocomplete="new-password"
                           class="{{ $field('password') }}">
                    <p class="mt-1 text-xs text-zinc-500">Щонайменше 8 символів.</p>
                    @error('password') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm text-zinc-300">Повторіть новий пароль</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                           class="{{ $field('password') }}">
                </div>

                <button type="submit" class="{{ $button }}">Змінити пароль</button>
            </form>
        </section>
    </div>
@endsection
