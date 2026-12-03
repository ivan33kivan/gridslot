<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request)
    {
        // Auth::attempt знаходить користувача за email і порівнює пароль із хешем у базі.
        // Другий параметр: «Запам'ятати мене» (вхід зберігається після закриття браузера).
        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Неправильний email або пароль.'])
                ->onlyInput('email');
        }

        // Після входу видаємо новий ідентифікатор сесії, щоб старий (можливо, підкинутий) став непридатним
        $request->session()->regenerate();

        $user = $request->user();

        // intended: якщо гостя відправили на вхід із захищеної сторінки, повертаємо його туди.
        // Інакше адміністратора ведемо в адмінпанель, решту в особистий кабінет.
        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('cabinet'))
            ->with('success', "Вітаємо, {$user->name}!");
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        // Стару сесію знищуємо, CSRF-токен видаємо новий
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Ви вийшли з облікового запису.');
    }
}
