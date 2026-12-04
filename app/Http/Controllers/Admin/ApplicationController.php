<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectApplicationRequest;
use App\Models\Application;

// Допуск гонщиків: адміністратор допускає або відхиляє заявки.
// Маршрути стоять у групі auth + admin, тож сюди потрапляє лише адміністратор.
class ApplicationController extends Controller
{
    public function admit(Application $application)
    {
        if ($error = $this->decisionError($application)) {
            return back()->with('error', $error);
        }

        if (! $application->isPending()) {
            return back()->with('error', 'Допустити можна лише заявку, яка ще на розгляді.');
        }

        // Поля допуску не входять у fillable, тому присвоюємо напряму
        $application->admission = 'admitted';
        $application->admission_note = null;
        $application->admission_decided_at = now();
        $application->save();

        return back()->with('success', "Гонщика «{$application->user->name}» допущено до заїзду.");
    }

    public function reject(RejectApplicationRequest $request, Application $application)
    {
        if ($error = $this->decisionError($application)) {
            return back()->with('error', $error);
        }

        if ($application->isRejected()) {
            return back()->with('error', 'Цю заявку вже відхилено.');
        }

        // Відхилена заявка стає скасованою, тому перестає займати місце.
        // admission = rejected не дасть гонщику подати її знову (перевірка в ApplicationController@store).
        $application->status = 'cancelled';
        $application->admission = 'rejected';
        $application->admission_note = $request->validated('reason');
        $application->admission_decided_at = now();
        $application->save();

        return back()->with('success', "Заявку гонщика «{$application->user->name}» відхилено, місце звільнено.");
    }

    // Спільні умови для обох рішень. Повертає текст помилки або null, якщо рішення можна прийняти.
    private function decisionError(Application $application): ?string
    {
        if ($application->status !== 'active') {
            return 'Заявку скасовано, рішення щодо неї прийняти не можна.';
        }

        // Заявки на заїзд в архіві заморожені, як і для гонщика
        if ($application->item->status !== 'published') {
            return 'Заїзд в архіві, рішення щодо його заявок уже не змінюються.';
        }

        if ($application->item->starts_at->isPast()) {
            return 'Заїзд уже розпочався, рішення про допуск приймати пізно.';
        }

        return null;
    }
}
