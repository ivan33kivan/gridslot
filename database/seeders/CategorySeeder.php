<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Картинг', 'slug' => 'karting'],
            ['name' => 'Дрифт', 'slug' => 'drift'],
            ['name' => 'Ралі-спринт', 'slug' => 'rally-sprint'],
            ['name' => 'Командний ендуранс', 'slug' => 'team-endurance'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}