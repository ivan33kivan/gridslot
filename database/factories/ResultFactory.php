<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

// Тестовий результат: перше місце в завершеному заїзді. У тестах місце і коло зазвичай задають явно.
class ResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory()->past(),
            'user_id' => User::factory(),
            'position' => 1,
            'best_lap_ms' => fake()->numberBetween(45000, 90000),
        ];
    }
}
