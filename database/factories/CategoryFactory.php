<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

// Тестова категорія з унікальним slug
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 100000);

        return [
            'name' => "Категорія {$number}",
            'slug' => "category-{$number}",
        ];
    }
}
