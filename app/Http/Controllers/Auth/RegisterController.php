<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $data = $request->validated();

        // Передаємо лише ім'я, email і пароль. Роль не передаємо взагалі: її немає у Fillable,
        // тому навіть підроблене поле role у запиті буде відкинуте, і в базі стане role = user.
        // Пароль зберігаємо тільки у вигляді хешу.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // Одразу входимо під новим обліковим записом і видаємо новий ідентифікатор сесії
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('cabinet')
            ->with('success', "Обліковий запис створено. Вітаємо, {$user->name}!");
    }
}
