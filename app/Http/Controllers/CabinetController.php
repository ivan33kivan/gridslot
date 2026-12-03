<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Особистий кабінет. Маршрут під middleware auth, тому користувач тут завжди є.
class CabinetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Заявки беремо через зв'язок користувача: у вибірку потрапляють лише його власні.
        // with() одразу підтягує заїзди і їхні категорії, щоб не робити окремий запит на кожен рядок.
        $applications = $user->applications()
            ->with('item.category')
            ->latest()
            ->get();

        return view('cabinet.index', compact('user', 'applications'));
    }
}
