<?php

use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ItemController as AdminItemController;
use App\Http\Controllers\Admin\ResultController as AdminResultController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RacerController;
use Illuminate\Support\Facades\Route;

// Публічні сторінки
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/items', [ItemController::class, 'index'])->name('items.index');
Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
// Сторінка гонщика. Приховану бачать лише власник і адміністратор, для решти її ніби немає (404).
Route::get('/racers/{user}', [RacerController::class, 'show'])->whereNumber('user')->name('racers.show');

// Реєстрація і вхід тільки для гостей. Того, хто вже увійшов, middleware guest відправить на головну.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    // Ім'я login обов'язкове: саме сюди middleware auth перенаправляє гостей
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

// Дії тільки для тих, хто увійшов. Гостя middleware auth перенаправить на вхід.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/cabinet', [CabinetController::class, 'index'])->name('cabinet');

    // Налаштування профілю: дані, аватарка, пароль
    Route::get('/cabinet/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/cabinet/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/cabinet/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::put('/cabinet/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/cabinet/racer', [ProfileController::class, 'updateRacer'])->name('profile.racer');

    Route::post('/items/{item}/apply', [ApplicationController::class, 'store'])->whereNumber('item')->name('applications.store');
    Route::patch('/applications/{application}/cancel', [ApplicationController::class, 'cancel'])->name('applications.cancel');
});

// Адмінпанель: адреси /admin/..., імена маршрутів admin.*
// auth: гостя перенаправить на вхід; admin: користувач без ролі admin отримає 403.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Статус змінюється окремими кнопками, а не у формі редагування
    Route::patch('items/{item}/publish', [AdminItemController::class, 'publish'])->name('items.publish');
    Route::patch('items/{item}/archive', [AdminItemController::class, 'archive'])->name('items.archive');

    // Результати завершеного заїзду (admin.items.results.edit / update)
    Route::get('items/{item}/results', [AdminResultController::class, 'edit'])->whereNumber('item')->name('items.results.edit');
    Route::put('items/{item}/results', [AdminResultController::class, 'update'])->whereNumber('item')->name('items.results.update');

    // Сім CRUD-маршрутів: index, create, store, show, edit, update, destroy
    Route::resource('items', AdminItemController::class);

    // Допуск гонщиків: рішення по окремій заявці (admin.applications.admit / reject)
    Route::patch('applications/{application}/admit', [AdminApplicationController::class, 'admit'])->name('applications.admit');
    Route::patch('applications/{application}/reject', [AdminApplicationController::class, 'reject'])->name('applications.reject');

    // Профіль гонщика: дані, лічильники і всі його заявки (admin.users.show)
    Route::get('users/{user}', [AdminUserController::class, 'show'])->whereNumber('user')->name('users.show');

    Route::get('stats', [StatsController::class, 'index'])->name('stats');
});
