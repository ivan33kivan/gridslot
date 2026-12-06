@props(['item'])

{{-- Кнопки керування заїздом: у таблиці заїздів і на сторінці заїзду --}}
@php
    $button = 'rounded-md border px-3 py-1.5 text-xs font-semibold whitespace-nowrap';
@endphp

<div {{ $attributes->class(['flex gap-2']) }}>
    <a href="{{ route('admin.items.edit', $item) }}"
       class="{{ $button }} border-zinc-700 text-zinc-200 hover:bg-zinc-800">Змінити</a>

    {{-- Результати вносять лише для завершеного заїзду; ту саму умову перевіряє Admin\ResultController --}}
    @if ($item->acceptsResults())
        <a href="{{ route('admin.items.results.edit', $item) }}"
           class="{{ $button }} border-violet-700 text-violet-300 hover:bg-violet-950">Результати</a>
    @endif

    {{-- Опублікований заїзд можна архівувати, чернетку чи архівний опублікувати --}}
    @if ($item->status === 'published')
        <form method="POST" action="{{ route('admin.items.archive', $item) }}"
              data-confirm="Перенести заїзд «{{ $item->title }}» в архів? Нові заявки на нього не прийматимуться.">
            @csrf
            @method('PATCH')
            <button type="submit" class="{{ $button }} border-amber-700 text-amber-300 hover:bg-amber-950">В архів</button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.items.publish', $item) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="{{ $button }} border-green-700 text-green-300 hover:bg-green-950">Опублікувати</button>
        </form>
    @endif

    {{-- Кнопка є завжди, а чи можна видаляти, вирішує сервер (заїзд із заявками він не видалить) --}}
    <form method="POST" action="{{ route('admin.items.destroy', $item) }}"
          data-confirm="Видалити заїзд «{{ $item->title }}»? Повернути його буде неможливо.">
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $button }} border-red-800 text-red-400 hover:bg-red-950">Видалити</button>
    </form>
</div>
