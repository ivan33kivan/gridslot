<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Адміністратор. Роль задаємо тут, бо через реєстрацію отримати admin неможливо.
        User::factory()->create([
            'name' => 'Адміністратор GridSlot',
            'email' => 'admin@gridslot.test',
            'role' => 'admin',
        ]);

        // Два гонщики з відомими даними для входу під час захисту
        User::factory()->create(['name' => 'Олександр Коваль', 'email' => 'oleksandr@gridslot.test']);
        User::factory()->create(['name' => 'Марія Шевчук', 'email' => 'maria@gridslot.test']);

        // Ще чотирнадцять гонщиків з випадковими українськими іменами (Faker, локаль uk_UA).
        // Стільки потрібно для контрольного прикладу: 15 активних заявок на заїзд із 20 місцями.
        User::factory(14)->create();
    }
}