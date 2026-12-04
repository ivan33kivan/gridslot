<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Подання і скасування заявок. Маршрути стоять під middleware auth, тому гість сюди не дійде.
class ApplicationController extends Controller
{
    public function store(Request $request, Item $item)
    {
        $user = $request->user();

        // Перевірки і запис в одній транзакції. lockForUpdate блокує рядок заїзду в базі:
        // інший запит на цей самий заїзд чекає, поки ця транзакція не завершиться.
        // Тому двоє людей не можуть одночасно зайняти останнє вільне місце.
        // Кожна гілка повертає пару [тип flash-повідомлення, текст].
        [$type, $message] = DB::transaction(function () use ($item, $user) {
            $item = Item::whereKey($item->id)->lockForUpdate()->first();

            if ($item->status !== 'published') {
                return ['error', 'Заявки на цей заїзд не приймаються: він не опублікований або в архіві.'];
            }

            if ($item->starts_at->isPast()) {
                return ['error', 'Заїзд уже розпочався, заявки не приймаються.'];
            }

            // Пара користувач + заїзд у таблиці унікальна, тож запис може бути лише один
            $application = Application::where('user_id', $user->id)->where('item_id', $item->id)->first();

            // Відхилену адміністратором заявку подати знову не можна, рішення остаточне
            if ($application?->isRejected()) {
                return ['error', 'Адміністратор відхилив вашу заявку на цей заїзд.'];
            }

            if ($application?->status === 'active') {
                return ['error', 'Ви вже подали заявку на цей заїзд.'];
            }

            $active = $item->activeApplications()->count();

            if ($active >= $item->capacity) {
                return ['error', 'Вільних місць немає, подати заявку неможливо.'];
            }

            if ($application) {
                // Повторне подання після скасування: активуємо стару заявку, нового запису не створюємо.
                // Попереднє рішення адміністратора вже не діє, тому заявка знову йде на розгляд.
                $application->status = 'active';
                $application->admission = 'pending';
                $application->admission_note = null;
                $application->admission_decided_at = null;
                $application->save();
            } else {
                // Нова заявка отримує admission = pending за замовчуванням
                Application::create(['user_id' => $user->id, 'item_id' => $item->id, 'status' => 'active']);
            }

            $left = $item->capacity - $active - 1;

            return ['success', "Заявку подано. Вільних місць лишилося: {$left}."];
        });

        return back()->with($type, $message);
    }

    public function cancel(Request $request, Application $application)
    {
        // Скасувати можна тільки власну заявку. is() порівнює user_id заявки з id того, хто увійшов.
        abort_unless($application->user()->is($request->user()), 403, 'Це чужа заявка, скасувати її може лише той, хто подав.');

        if ($application->status !== 'active') {
            return back()->with('error', 'Цю заявку вже скасовано.');
        }

        // Архів означає, що заїзд закрито: його заявки лишаються як є, змінювати їх уже не можна.
        // Якщо адміністратор знову опублікує заїзд, скасування знову стане доступним.
        if ($application->item->status !== 'published') {
            return back()->with('error', 'Заїзд в архіві, заявку на нього вже не можна скасувати.');
        }

        // Після старту заявку не скасовуємо: вона лишається в історії як участь у заїзді
        if ($application->item->starts_at->isPast()) {
            return back()->with('error', 'Заїзд уже розпочався, скасувати заявку не можна.');
        }

        // Скасована заявка не рахується в активних, тому місце звільняється автоматично
        $application->update(['status' => 'cancelled']);

        return back()->with('success', 'Заявку скасовано, місце звільнено.');
    }
}
