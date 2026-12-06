<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'GridSlot')</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-zinc-950 text-zinc-100 antialiased">
    @php
        // Класи пункту меню: активний пункт (поточна сторінка) підсвічуємо
        $navLink = fn (bool $active) => 'block rounded-md px-3 py-2 text-sm font-medium '
            . ($active ? 'bg-zinc-800 text-white' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white');
    @endphp

    <header class="border-b border-zinc-800 bg-zinc-900">
        <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-y-2 px-4 py-3">
            <a href="{{ url('/') }}" class="text-xl font-extrabold tracking-tight">
                Grid<span class="text-red-500">Slot</span>
            </a>

            {{-- Кнопка меню, видима тільки на вузьких екранах --}}
            <button type="button" id="menu-toggle"
                    class="rounded-md border border-zinc-700 px-3 py-1.5 text-sm text-zinc-300 md:hidden"
                    aria-controls="main-menu" aria-expanded="false">
                Меню
            </button>

            <div id="main-menu" class="hidden w-full flex-col gap-1 md:flex md:w-auto md:flex-row md:items-center">
                <a href="{{ url('/') }}" class="{{ $navLink(request()->is('/')) }}">Головна</a>
                <a href="{{ url('/items') }}" class="{{ $navLink(request()->is('items*')) }}">Каталог заїздів</a>
                <a href="{{ route('leaderboard') }}" class="{{ $navLink(request()->is('leaderboard*')) }}">Рейтинг</a>

                @auth
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ url('/admin') }}" class="{{ $navLink(request()->is('admin*')) }}">Адмінпанель</a>
                    @endif
                    <a href="{{ url('/cabinet') }}" class="{{ $navLink(request()->is('cabinet*')) }}">
                        <span class="flex items-center gap-2">
                            <x-avatar :user="auth()->user()" size="sm" />
                            Кабінет
                        </span>
                    </a>

                    {{-- Вихід тільки POST-запитом із CSRF-токеном, звичайним посиланням його не викликати --}}
                    <form method="POST" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="{{ $navLink(false) }} w-full text-left">Вихід</button>
                    </form>
                @else
                    <a href="{{ url('/login') }}" class="{{ $navLink(request()->is('login')) }}">Вхід</a>
                    <a href="{{ url('/register') }}"
                       class="block rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-500">
                        Реєстрація
                    </a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
        {{-- Повідомлення після дій: збереження, заявка тощо --}}
        @if (session('success'))
            <div class="mb-6 rounded-md border border-green-700 bg-green-950 px-4 py-3 text-sm text-green-300">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-md border border-red-700 bg-red-950 px-4 py-3 text-sm text-red-300">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-zinc-800 py-6 text-center text-sm text-zinc-500">
        GridSlot © {{ date('Y') }}. Реєстрація на любительські автоперегони.
    </footer>
</body>
</html>