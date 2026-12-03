{{--
    Посилання на сторінки для $items->links('partials.pagination').
    Laravel передає сюди $paginator (поточна сторінка, адреси) і $elements (номери сторінок і «…» між ними).
--}}
@php
    $box = 'rounded-md border px-3 py-2 text-sm';
    $link = $box . ' border-zinc-700 text-zinc-200 hover:bg-zinc-800';
    $disabled = $box . ' border-zinc-800 text-zinc-600';
@endphp

@if ($paginator->hasPages())
    <nav class="mt-8 flex flex-wrap items-center justify-center gap-2" aria-label="Сторінки каталогу">
        @if ($paginator->onFirstPage())
            <span class="{{ $disabled }}">← Назад</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}">← Назад</a>
        @endif

        @foreach ($elements as $element)
            {{-- Рядок означає пропуск у нумерації («…») --}}
            @if (is_string($element))
                <span class="px-2 text-sm text-zinc-500">{{ $element }}</span>
            @endif

            {{-- Масив: номер сторінки => адреса --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="{{ $box }} border-red-600 bg-red-600 font-semibold text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $link }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">Далі →</a>
        @else
            <span class="{{ $disabled }}">Далі →</span>
        @endif
    </nav>
@endif
