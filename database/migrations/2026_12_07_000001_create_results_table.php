<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            // Заїзд із результатами видалити не можна (як і заїзд із заявками)
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            // Разом із користувачем зникають і його результати
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Місце у фініші. Порожнє означає «не фінішував».
            $table->unsignedSmallInteger('position')->nullable();
            // Найкраще коло в мілісекундах (1:23.456 = 83456). Порожнє, якщо час не міряли (наприклад, дрифт).
            $table->unsignedInteger('best_lap_ms')->nullable();
            $table->timestamps();

            // Один результат на гонщика в заїзді і одне місце на одного гонщика.
            // Порожніх місць може бути кілька: NULL у unique-індексі не вважається повтором.
            $table->unique(['item_id', 'user_id']);
            $table->unique(['item_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
