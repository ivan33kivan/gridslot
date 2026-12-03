<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ItemController as AdminItemController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

// Публічні сторінки
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/items', [ItemController::class, 'index'])->name('items.index');
Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');

// Адмінпанель: адреси /admin/..., імена маршрутів admin.*
// Поки входу немає, сторінки відкриті. На етапі 7 група отримає middleware auth і admin.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Статус змінюється окремими кнопками, а не у формі редагування
    Route::patch('items/{item}/publish', [AdminItemController::class, 'publish'])->name('items.publish');
    Route::patch('items/{item}/archive', [AdminItemController::class, 'archive'])->name('items.archive');

    // Сім CRUD-маршрутів: index, create, store, show, edit, update, destroy
    Route::resource('items', AdminItemController::class);
});
