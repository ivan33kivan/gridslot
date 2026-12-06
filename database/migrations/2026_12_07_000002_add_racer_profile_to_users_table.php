<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Профіль гонщика: заповнює сам користувач, усі поля необов'язкові
            $table->unsignedSmallInteger('racing_number')->nullable()->unique()->after('avatar_path'); // гоночний номер 1–999
            $table->string('city', 100)->nullable()->after('racing_number');
            $table->string('vehicle', 100)->nullable()->after('city');     // автомобіль або карт
            $table->text('bio')->nullable()->after('vehicle');             // про себе
            $table->date('birth_date')->nullable()->after('bio');          // публічно не показується ніколи
            $table->boolean('show_age')->default(false)->after('birth_date');      // показувати вік на сторінці
            $table->boolean('profile_public')->default(true)->after('show_age');   // сторінку бачать усі
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['racing_number']);
            $table->dropColumn(['racing_number', 'city', 'vehicle', 'bio', 'birth_date', 'show_age', 'profile_public']);
        });
    }
};
