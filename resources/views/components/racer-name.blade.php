@props(['user'])

{{-- Ім'я гонщика в публічних списках (рейтинг, результати, лідери) з гоночним номером.
     Посилання на сторінку гонщика лише тоді, коли вона публічна; інакше просто ім'я. --}}
<span {{ $attributes->class(['inline-flex flex-wrap items-baseline gap-x-2']) }}>
    @if ($user->hasPublicPage())
        <a href="{{ route('racers.show', $user) }}" class="font-medium hover:text-red-400">{{ $user->name }}</a>
    @else
        <span class="font-medium">{{ $user->name }}</span>
    @endif

    @if ($user->racing_number)
        <span class="font-mono text-xs font-semibold text-red-400">#{{ $user->racing_number }}</span>
    @endif
</span>
