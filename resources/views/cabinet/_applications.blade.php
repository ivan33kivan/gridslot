{{-- Таблиця заявок у кабінеті. Використовується двічі: для майбутніх заїздів і для історії. --}}
<div class="mt-4 overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
    <table class="w-full min-w-3xl text-left text-sm">
        <thead class="border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
            <tr>
                <th class="px-4 py-3 font-medium">Заїзд</th>
                <th class="px-4 py-3 font-medium">Старт</th>
                <th class="px-4 py-3 font-medium">Дата подання</th>
                <th class="px-4 py-3 font-medium">Статус</th>
                <th class="px-4 py-3 font-medium">Допуск</th>
                <th class="px-4 py-3 text-right font-medium">Дія</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-800">
            @foreach ($applications as $application)
                @php
                    $item = $application->item;
                @endphp
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('items.show', $item) }}" class="font-medium hover:text-red-400">{{ $item->title }}</a>
                        <p class="text-xs text-zinc-500">
                            {{ $item->category->name }}
                            @if ($item->status === 'archived')
                                · заїзд в архіві
                            @endif
                        </p>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $item->starts_at->format('d.m.Y, H:i') }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-zinc-400">{{ $application->created_at->format('d.m.Y, H:i') }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$application->status" /></td>
                    <td class="px-4 py-3">
                        {{-- Рішення адміністратора. Для заявки, яку гонщик скасував сам, допуск уже не важливий. --}}
                        @if ($application->status === 'cancelled' && ! $application->isRejected())
                            <span class="text-zinc-600">—</span>
                        @else
                            <x-status-badge :status="$application->admission" />
                            @if ($application->isRejected())
                                <p class="mt-1 max-w-56 text-xs text-zinc-400">Причина: {{ $application->admission_note ?? 'не вказана.' }}</p>
                            @endif
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        {{-- Кнопки лише для зручності: ApplicationController перевіряє ці умови ще раз --}}
                        @if ($application->status === 'active' && $item->status === 'archived')
                            <span class="text-xs text-zinc-500">Заїзд в архіві</span>
                        @elseif ($application->status === 'active' && $item->starts_at->isFuture())
                            <form method="POST" action="{{ route('applications.cancel', $application) }}"
                                  data-confirm="Скасувати заявку на заїзд «{{ $item->title }}»?">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="whitespace-nowrap rounded-md border border-red-800 px-3 py-1.5 text-xs font-semibold text-red-400 hover:bg-red-950">
                                    Скасувати
                                </button>
                            </form>
                        @elseif ($application->status === 'active')
                            <span class="text-xs text-zinc-500">Заїзд розпочався</span>
                        @elseif ($application->isRejected())
                            {{-- Після відхилення адміністратором подати заявку знову не можна --}}
                            <span class="text-xs text-zinc-500">Подати знову не можна</span>
                        @elseif ($item->status === 'published' && $item->starts_at->isFuture() && $item->free_places > 0)
                            {{-- Повторне подання активує цю ж заявку, вона знову піде на розгляд --}}
                            <form method="POST" action="{{ route('applications.store', $item) }}">
                                @csrf
                                <button type="submit"
                                        class="whitespace-nowrap rounded-md border border-green-700 px-3 py-1.5 text-xs font-semibold text-green-300 hover:bg-green-950">
                                    Подати знову
                                </button>
                            </form>
                        @else
                            <span class="text-zinc-600">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
