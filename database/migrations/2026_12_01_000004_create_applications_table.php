<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Заїзд із заявками фізично видалити не можна, тільки архівувати
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();

            // Один користувач має не більше одного запису на один заїзд
            $table->unique(['user_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};