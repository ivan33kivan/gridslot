<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

// Профіль гонщика для адміністратора: дані, лічильники і всі його заявки.
// Маршрут у групі auth + admin, тому звичайний користувач сюди не потрапить (403).
class UserController extends Controller
{
    public function show(User $user)
    {
        // Перечитуємо користувача разом із тими самими лічильниками, що й у картці при наведенні на ім'я
        $user = User::withRacingStats()->findOrFail($user->id);

        // Усі заявки гонщика з заїздами, найсвіжіші заїзди першими
        $applications = $user->applications()
            ->with('item.category')
            ->get()
            ->sortByDesc(fn ($application) => $application->item->starts_at)
            ->values();

        // Результати гонщика, новіші заїзди першими
        $results = $user->results()
            ->with('item.category')
            ->get()
            ->sortByDesc(fn ($result) => $result->item->starts_at)
            ->values();

        return view('admin.users.show', compact('user', 'applications', 'results'));
    }
}
