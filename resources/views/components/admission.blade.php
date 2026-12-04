@props(['application', 'withDate' => false])

{{-- Стан допуску заявки: бейдж, причина відхилення і (за потреби) дата рішення.
     Якщо гонщик скасував заявку сам, допуск уже не важливий, тому показуємо прочерк. --}}
@if ($application->status === 'cancelled' && ! $application->isRejected())
    <span class="text-zinc-600">—</span>
@else
    <x-status-badge :status="$application->admission" />

    @if ($application->isRejected())
        <p class="mt-1 max-w-56 text-xs text-zinc-400">Причина: {{ $application->admission_note ?? 'не вказана.' }}</p>
    @endif

    @if ($withDate && $application->admission_decided_at)
        <p class="mt-1 text-xs text-zinc-500">Рішення: {{ $application->admission_decided_at->format('d.m.Y, H:i') }}</p>
    @endif
@endif
