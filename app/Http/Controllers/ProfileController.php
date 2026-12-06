<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UpdateRacerProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// Налаштування профілю: ім'я, email, аватарка, пароль.
// Маршрути під middleware auth, і кожен метод працює лише з тим, хто увійшов, тож чужий профіль не змінити.
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('cabinet.profile', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();

        // Нова аватарка замінює стару, старий файл видаляємо
        if ($request->hasFile('avatar')) {
            $newPath = $request->file('avatar')->store('avatars', 'public');

            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $user->avatar_path = $newPath;
        }

        $user->fill($request->safe()->only(['name', 'email']))->save();

        return redirect()->route('profile.edit')->with('success', 'Особисті дані збережено.');
    }

    public function destroyAvatar(Request $request)
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            // avatar_path не входить у Fillable, тому присвоюємо напряму, а не через update([...])
            $user->avatar_path = null;
            $user->save();
        }

        return redirect()->route('profile.edit')->with('success', 'Аватарку прибрано.');
    }

    // Блок «Профіль гонщика»: номер, місто, авто, про себе, дата народження, галочки видимості.
    // Поля в Fillable, тому fill() бере лише перевірені значення з Form Request.
    public function updateRacer(UpdateRacerProfileRequest $request)
    {
        $request->user()->fill($request->validated())->save();

        return redirect()->route('profile.edit')->with('success', 'Профіль гонщика збережено.');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $request->user()->update(['password' => Hash::make($request->validated('password'))]);

        return redirect()->route('profile.edit')->with('success', 'Пароль змінено.');
    }
}
