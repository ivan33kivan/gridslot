{{-- Меню розділу адміністратора, стоїть угорі кожної сторінки адмінки --}}
@php
    $tab = fn (bool $active) => 'rounded-md px-3 py-2 text-sm font-medium '
        . ($active ? 'bg-red-600 text-white' : 'text-zinc-300 hover:bg-zinc-800 hover:text-white');
@endphp

<nav class="mb-8 flex flex-wrap items-center gap-1 rounded-xl border border-zinc-800 bg-zinc-900 p-2">
    <span class="px-3 py-2 text-xs font-semibold uppercase tracking-widest text-zinc-500">Адмінпанель</span>
    <a href="{{ route('admin.dashboard') }}" class="{{ $tab(request()->routeIs('admin.dashboard')) }}">Огляд</a>
    <a href="{{ route('admin.items.index') }}"
       class="{{ $tab(request()->routeIs('admin.items.*') && ! request()->routeIs('admin.items.create')) }}">Заїзди</a>
    <a href="{{ route('admin.items.create') }}" class="{{ $tab(request()->routeIs('admin.items.create')) }}">Новий заїзд</a>
    <a href="{{ route('admin.stats') }}" class="{{ $tab(request()->routeIs('admin.stats')) }}">Статистика</a>
</nav>
