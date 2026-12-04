<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Прибираємо аватарки, які користувачі завантажили до повторного заповнення бази
        Storage::disk('public')->deleteDirectory('avatars');

        // Адміністратор. Роль задаємо тут, бо через реєстрацію отримати admin неможливо.
        User::factory()->create([
            'name' => 'Адміністратор GridSlot',
            'email' => 'admin@gridslot.test',
            'role' => 'admin',
        ]);

        // Два гонщики з відомими даними для входу під час захисту
        User::factory()->create(['name' => 'Олександр Рачинець', 'email' => 'oleksandr@gridslot.test']);
        User::factory()->create(['name' => 'Марія Заруднєвіч', 'email' => 'maria@gridslot.test']);

        // Ще чотирнадцять гонщиків з випадковими українськими іменами (Faker, локаль uk_UA).
        // Стільки потрібно для контрольного прикладу: 15 активних заявок на заїзд із 20 місцями.
        User::factory(14)->create();
    }
}