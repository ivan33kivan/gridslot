<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

// Тестова заявка: новий гонщик подає активну заявку на новий заїзд
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'item_id' => Item::factory(),
            'status' => 'active',
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }

    // Адміністратор допустив гонщика
    public function admitted(): static
    {
        return $this->state(['admission' => 'admitted', 'admission_decided_at' => now()]);
    }

    // Адміністратор відхилив заявку: вона скасована і не займає місця
    public function rejected(?string $reason = null): static
    {
        return $this->state([
            'status' => 'cancelled',
            'admission' => 'rejected',
            'admission_note' => $reason,
            'admission_decided_at' => now(),
        ]);
    }
}
