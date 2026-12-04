<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            // Рішення адміністратора про допуск. Поле status (active, cancelled) лишається окремо:
            // воно показує, чи займає заявка місце, а admission показує, чи допущено гонщика.
            $table->enum('admission', ['pending', 'admitted', 'rejected'])->default('pending')->after('status');
            // Причина відхилення (необов'язкова)
            $table->string('admission_note', 255)->nullable()->after('admission');
            // Коли адміністратор прийняв рішення
            $table->timestamp('admission_decided_at')->nullable()->after('admission_note');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['admission', 'admission_note', 'admission_decided_at']);
        });
    }
};
