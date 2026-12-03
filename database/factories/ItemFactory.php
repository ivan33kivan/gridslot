<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

// Тестовий заїзд. За замовчуванням опублікований, стартує через 3–60 днів, 10 місць.
class ItemFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(3, 60))->setTime(10, 0);

        return [
            'category_id' => Category::factory(),
            'created_by' => User::factory()->admin(),
            'title' => 'Тестовий заїзд ' . fake()->unique()->numberBetween(1, 100000),
            'description' => 'Опис тестового заїзду, довший за двадцять символів.',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'capacity' => 10,
            'image_path' => null,
            'status' => 'published',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function archived(): static
    {
        return $this->state(['status' => 'archived']);
    }

    // Заїзд, який уже відбувся (5 днів тому)
    public function past(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subDays(5)->setTime(10, 0),
            'ends_at' => now()->subDays(5)->setTime(13, 0),
        ]);
    }
}
