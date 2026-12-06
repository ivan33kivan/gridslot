@props(['user'])

{{-- Ім'я гонщика в адмінці: посилання на його профіль.
     При наведенні мишки або фокусі з клавіатури app.js показує поруч картку з короткою інформацією,
     щоб не переходити на іншу сторінку. Лічильники приходять з User::scopeWithRacingStats. --}}
<span data-user-card class="inline-block">
    <a href="{{ route('admin.users.show', $user) }}"
       class="font-medium underline decoration-zinc-600 decoration-dotted underline-offset-4 hover:text-red-400 hover:decoration-red-400">
        {{ $user->name }}
    </a>

    {{-- position: fixed, щоб картку не обрізав блок таблиці з горизонтальним прокручуванням.
         Для читачів екрана вона прихована: ті самі дані є на сторінці профілю за посиланням вище. --}}
    <span data-user-card-popup aria-hidden="true"
          class="fixed z-50 hidden w-72 rounded-xl border border-zinc-700 bg-zinc-900 p-4 text-left text-sm font-normal normal-case tracking-normal shadow-2xl shadow-black/60">
        <span class="flex items-center gap-3">
            <x-avatar :user="$user" />
            <span class="min-w-0">
                <span class="block truncate font-semibold text-zinc-100">{{ $user->name }}</span>
                <span class="block truncate text-xs text-zinc-400">{{ $user->email }}</span>
            </span>
        </span>

        <span class="mt-2 block text-xs text-zinc-500">
            {{ $user->isAdmin() ? 'Адміністратор' : 'Гонщик' }} · у GridSlot з {{ $user->created_at->format('d.m.Y') }}
        </span>

        {{-- Адміністратор бачить вік і дату народження завжди, навіть якщо гонщик сховав вік на своїй сторінці --}}
        <span class="mt-1 block text-xs text-zinc-300">
            @if ($user->racing_number)
                <span class="font-mono font-semibold text-red-400">#{{ $user->racing_number }}</span> ·
            @endif
            @if ($user->birth_date)
                {{ $user->age }} р. ({{ $user->birth_date->format('d.m.Y') }})
            @else
                вік не вказано
            @endif
        </span>

        <span class="mt-3 grid grid-cols-2 gap-2 text-xs">
            @foreach ([
                ['Завершених заїздів з допуском', $user->finished_races_count],
                ['Записаний на майбутні', $user->upcoming_count],
                ['Скасував сам', $user->self_cancelled_count],
                ['Відхилено адміністратором', $user->rejected_count],
            ] as [$label, $value])
                <span class="block rounded-md bg-zinc-950 p-2">
                    <span class="block text-zinc-500">{{ $label }}</span>
                    <span class="mt-0.5 block text-lg font-bold text-zinc-100">{{ $value ?? 0 }}</span>
                </span>
            @endforeach
        </span>

        <span class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs font-semibold">
            <a href="{{ route('admin.users.show', $user) }}" tabindex="-1" class="text-red-400 hover:text-red-300">
                Відкрити профіль →
            </a>
            @unless ($user->isAdmin())
                <a href="{{ route('racers.show', $user) }}" tabindex="-1" class="text-zinc-300 hover:text-white">
                    Сторінка гонщика{{ $user->profile_public ? '' : ' (прихована)' }} →
                </a>
            @endunless
        </span>
    </span>
</span>
