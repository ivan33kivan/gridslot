{{--
    Поля заїзду, спільні для створення і редагування.
    old() повертає те, що ввели перед помилкою; якщо помилки не було, береться значення із заїзду.
--}}
@php
    // Поле з помилкою отримує червону рамку
    $field = fn (string $name) => 'mt-1 w-full rounded-md border bg-zinc-950 px-3 py-2 text-sm [color-scheme:dark] focus:outline-none '
        . ($errors->has($name) ? 'border-red-500' : 'border-zinc-700 focus:border-red-500');
    $error = 'mt-1 text-sm text-red-400';
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="title" class="block text-sm text-zinc-300">Назва</label>
        <input type="text" id="title" name="title" value="{{ old('title', $item->title) }}" class="{{ $field('title') }}">
        @error('title') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="category_id" class="block text-sm text-zinc-300">Категорія</label>
        <select id="category_id" name="category_id" class="{{ $field('category_id') }}">
            <option value="">Оберіть категорію</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id) == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="capacity" class="block text-sm text-zinc-300">Кількість місць</label>
        <input type="number" id="capacity" name="capacity" value="{{ old('capacity', $item->capacity) }}" class="{{ $field('capacity') }}">
        @error('capacity') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="starts_at" class="block text-sm text-zinc-300">Початок</label>
        {{-- datetime-local чекає значення у форматі 2026-12-20T10:00 --}}
        <input type="datetime-local" id="starts_at" name="starts_at"
               value="{{ old('starts_at', $item->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $field('starts_at') }}">
        @error('starts_at') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="ends_at" class="block text-sm text-zinc-300">Завершення</label>
        <input type="datetime-local" id="ends_at" name="ends_at"
               value="{{ old('ends_at', $item->ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $field('ends_at') }}">
        @error('ends_at') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm text-zinc-300">Опис</label>
        <textarea id="description" name="description" rows="7" class="{{ $field('description') }}">{{ old('description', $item->description) }}</textarea>
        @error('description') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>
</div>
