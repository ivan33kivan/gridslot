<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // php artisan serve передає вбудованому серверу PHP лише кілька змінних середовища.
        // У Windows серед них немає TEMP і TMP, тож сервер не знаходить тимчасової папки
        // і будь-яке завантаження файлу (фото заїзду) закінчується помилкою. Додаємо їх до списку.
        if ($this->app->runningInConsole()) {
            ServeCommand::$passthroughVariables = [...ServeCommand::$passthroughVariables, 'TEMP', 'TMP'];
        }
    }
}
