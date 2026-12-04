@props(['user', 'size' => 'md'])

{{-- Аватарка користувача. Якщо фото немає, показуємо ініціали в кружечку. --}}
@php
    $sizes = ['sm' => 'h-7 w-7 text-xs', 'md' => 'h-10 w-10 text-sm', 'lg' => 'h-20 w-20 text-2xl'];
    $box = 'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full ' . $sizes[$size];
@endphp

@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="Аватарка: {{ $user->name }}" {{ $attributes->class([$box, 'object-cover']) }}>
@else
    <span {{ $attributes->class([$box, 'bg-red-600 font-semibold text-white']) }} aria-hidden="true">{{ $user->initials }}</span>
@endif
