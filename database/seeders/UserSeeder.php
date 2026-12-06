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

        // Два гонщики з відомими даними для входу під час захисту.
        // Олександр показує вік на своїй сторінці, Марія вік приховує.
        User::factory()->create([
            'name' => 'Олександр Рачинець',
            'email' => 'oleksandr@gridslot.test',
            'racing_number' => 27,
            'city' => 'Київ',
            'vehicle' => 'Mazda MX-5 (NA)',
            'bio' => "Катаюся на картах з 2019 року, з минулого сезону пробую ралі-спринт.\nНайбільше люблю нічні заїзди і довгі гонки зі змінами пілотів.",
            'birth_date' => '1998-05-14',
            'show_age' => true,
        ]);
        User::factory()->create([
            'name' => 'Марія Заруднєвіч',
            'email' => 'maria@gridslot.test',
            'racing_number' => 7,
            'city' => 'Львів',
            'vehicle' => 'Subaru Impreza WRX',
            'bio' => "Почала з дрифт-тренувань для новачків.\nТепер готую машину до ралі-спринтів на ґрунті.",
            'birth_date' => '2001-09-03',
            'show_age' => false,
        ]);

        // Ще чотирнадцять гонщиків з випадковими українськими іменами (Faker, локаль uk_UA).
        // Стільки потрібно для контрольного прикладу: 15 активних заявок на заїзд із 20 місцями.
        $racers = User::factory(14)->create();

        // Частина випадкових гонщиків заповнила профіль, решта ні.
        // [номер у списку $racers => [номер, місто, авто, дата народження, показувати вік, сторінка публічна]]
        // Гонщик під номером 6 у списку лідирує в сезоні 2026, тому має гоночний номер 1 (його обирає лише лідер).
        // Гонщик під номером 1 у списку приховав сторінку: у рейтингу він без посилання.
        $profiles = [
            0 => [11, 'Харків', 'Карт Sodi RT8', '1995-02-20', true, true],
            1 => [33, 'Одеса', 'BMW E36 328i', '1990-11-08', false, false],
            2 => [44, 'Дніпро', 'Карт CRG KT2', '2003-07-19', true, true],
            3 => [55, 'Вінниця', 'Toyota GT86', '1993-04-02', false, true],
            6 => [1, 'Київ', 'Honda Civic Type R', '1997-12-30', false, true],
            11 => [88, 'Запоріжжя', 'Lada 2107 для ралі', '1988-06-25', true, true],
        ];

        foreach ($profiles as $index => [$number, $city, $vehicle, $birthDate, $showAge, $public]) {
            $racers[$index]->update([
                'racing_number' => $number,
                'city' => $city,
                'vehicle' => $vehicle,
                'birth_date' => $birthDate,
                'show_age' => $showAge,
                'profile_public' => $public,
            ]);
        }
    }
}
