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

        {{-- Профіль гонщика: дані для публічної сторінки. В адміністратора такої сторінки немає. --}}
        @unless ($user->isAdmin())
            <section class="rounded-xl border border-zinc-800 bg-zinc-900 p-6 lg:col-span-2">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="text-lg font-semibold">Профіль гонщика</h2>
                    <a href="{{ route('racers.show', $user) }}" class="text-sm font-semibold text-red-400 hover:text-red-300">
                        Переглянути мою сторінку →
                    </a>
                </div>
                <p class="mt-1 text-sm text-zinc-400">
                    Ці дані бачать на вашій сторінці гонщика. Усі поля необов'язкові. Email і дату народження там не показуємо ніколи.
                </p>

                <form method="POST" action="{{ route('profile.racer') }}" novalidate class="mt-5 grid gap-5 md:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="racing_number" class="block text-sm text-zinc-300">Гоночний номер</label>
                        <input type="number" id="racing_number" name="racing_number" min="1" max="999"
                               value="{{ old('racing_number', $user->racing_number) }}" placeholder="Наприклад, 27"
                               class="{{ $field('racing_number') }}">
                        <p class="mt-1 text-xs text-zinc-500">
                            Від 1 до 999. Номер не може бути таким самим, як в іншого гонщика.
                            @if ($leader?->is($user))
                                <span class="font-semibold text-amber-300">Ви лідер рейтингу, тож можете взяти номер 1.</span>
                            @else
                                Номер 1 може обрати лише лідер рейтингу{{ $leader ? ' (зараз це ' . $leader->name . ')' : '' }}.
                            @endif
                        </p>
                        @error('racing_number') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="birth_date" class="block text-sm text-zinc-300">Дата народження</label>
                        <input type="date" id="birth_date" name="birth_date"
                               value="{{ old('birth_date', $user->birth_date?->format('Y-m-d')) }}"
                               class="{{ $field('birth_date') }} [color-scheme:dark]">
                        <p class="mt-1 text-xs text-zinc-500">Саму дату ніхто, крім адміністратора, не побачить. Вік показуємо лише за вашою згодою.</p>
                        @error('birth_date') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="city" class="block text-sm text-zinc-300">Місто</label>
                        <input type="text" id="city" name="city" maxlength="100" value="{{ old('city', $user->city) }}"
                               class="{{ $field('city') }}">
                        @error('city') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="vehicle" class="block text-sm text-zinc-300">Автомобіль або карт</label>
                        <input type="text" id="vehicle" name="vehicle" maxlength="100" value="{{ old('vehicle', $user->vehicle) }}"
                               placeholder="Наприклад, Mazda MX-5" class="{{ $field('vehicle') }}">
                        @error('vehicle') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="bio" class="block text-sm text-zinc-300">Про себе</label>
                        <textarea id="bio" name="bio" rows="4" maxlength="500" class="{{ $field('bio') }}">{{ old('bio', $user->bio) }}</textarea>
                        <p class="mt-1 text-xs text-zinc-500">До 500 символів.</p>
                        @error('bio') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-3 md:col-span-2">
                        <label class="flex items-center gap-3 text-sm text-zinc-300">
                            <input type="checkbox" name="show_age" value="1" @checked(old('show_age', $user->show_age))
                                   class="h-4 w-4 rounded border-zinc-600 bg-zinc-950 accent-red-600">
                            Показувати мій вік
                        </label>
                        <label class="flex items-center gap-3 text-sm text-zinc-300">
                            <input type="checkbox" name="profile_public" value="1" @checked(old('profile_public', $user->profile_public))
                                   class="h-4 w-4 rounded border-zinc-600 bg-zinc-950 accent-red-600">
                            Показувати мою сторінку публічно
                        </label>
                        <p class="text-xs text-zinc-500">Якщо сторінку приховати, її бачитимете лише ви й адміністратор, а в рейтингу ваше ім'я буде без посилання.</p>
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit" class="{{ $button }}">Зберегти профіль гонщика</button>
                    </div>
                </form>
            </section>
        @endunless
    </div>
@endsection
