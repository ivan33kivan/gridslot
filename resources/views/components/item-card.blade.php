@props(['item'])

<article class="flex flex-col overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900">
    @if ($item->image_url)
        <img src="{{ $item->image_url }}" alt="{{ $item->title }}"
             class="h-44 w-full object-cover">
    @else
        {{-- Заглушка, якщо в заїзду немає фото --}}
        <div class="flex h-44 items-center justify-center bg-linear-to-br from-red-700 to-zinc-900 text-lg font-bold text-white/80">
            {{ $item->category->name }}
        </div>
    @endif

    <div class="flex flex-1 flex-col p-4">
        <span class="text-xs font-semibold uppercase tracking-wide text-red-400">{{ $item->category->name }}</span>
        <h3 class="mt-1 text-lg font-semibold">{{ $item->title }}</h3>
        <p class="mt-2 text-sm text-zinc-400">{{ Str::limit($item->description, 100) }}</p>

        <dl class="mt-4 space-y-1 text-sm">
            <div class="flex justify-between gap-2">
                <dt class="text-zinc-500">Старт</dt>
                <dd>{{ $item->starts_at->format('d.m.Y, H:i') }}</dd>
            </div>
            {{-- Для заїзду, що вже закінчився, вільні місця нічого не значать: показуємо, скільки людей їхало --}}
            @if ($item->ends_at->isPast())
                <div class="flex justify-between gap-2">
                    <dt class="text-zinc-500">Учасників</dt>
                    <dd>{{ $item->active_count }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-zinc-500">Стан</dt>
                    <dd class="font-semibold text-zinc-300">Завершено</dd>
                </div>
            @else
                <div class="flex justify-between gap-2">
                    <dt class="text-zinc-500">Вільних місць</dt>
                    @if ($item->free_places > 0)
                        <dd>{{ $item->free_places }} з {{ $item->capacity }}</dd>
                    @else
                        <dd class="font-semibold text-red-400">Місць немає</dd>
                    @endif
                </div>
            @endif
        </dl>

        <div class="mt-auto pt-4">
            <a href="{{ url('/items/' . $item->id) }}"
               class="block rounded-md bg-red-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-red-500">
                Детальніше
            </a>
        </div>
    </div>
</article>