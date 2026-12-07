<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Публічні сторінки і каталог: пошук, фільтри, пагінація, 404
class PublicPagesTest extends TestCase
{
    use RefreshDatabase; // кожен тест починається з порожньої бази (sqlite у пам'яті)

    public function test_main_pages_open(): void
    {
        $item = Item::factory()->create(['title' => 'Вечірній спринт']);

        $this->get('/')->assertOk()->assertSee('Вечірній спринт');
        $this->get('/items')->assertOk();
        $this->get("/items/{$item->id}")->assertOk()->assertSee('Вечірній спринт');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_catalog_shows_only_published_items(): void
    {
        Item::factory()->create(['title' => 'Опублікований заїзд']);
        Item::factory()->draft()->create(['title' => 'Заїзд-чернетка']);
        Item::factory()->archived()->create(['title' => 'Архівний заїзд']);

        $this->get('/items')
            ->assertSee('Опублікований заїзд')
            ->assertDontSee('Заїзд-чернетка')
            ->assertDontSee('Архівний заїзд');
    }

    public function test_search_by_title(): void
    {
        Item::factory()->create(['title' => 'Нічний спринт']);
        Item::factory()->create(['title' => 'Денний дрифт']);

        $this->get('/items?q=спринт')
            ->assertSee('Нічний спринт')
            ->assertDontSee('Денний дрифт');
    }

    public function test_category_and_date_filters_work_together(): void
    {
        $karting = Category::factory()->create(['slug' => 'karting']);
        $drift = Category::factory()->create(['slug' => 'drift']);

        $soon = now()->addDays(10)->setTime(10, 0);
        $later = now()->addDays(40)->setTime(10, 0);

        Item::factory()->for($karting)->create(['title' => 'Картинг скоро', 'starts_at' => $soon, 'ends_at' => $soon->copy()->addHours(2)]);
        Item::factory()->for($karting)->create(['title' => 'Картинг пізніше', 'starts_at' => $later, 'ends_at' => $later->copy()->addHours(2)]);
        Item::factory()->for($drift)->create(['title' => 'Дрифт скоро', 'starts_at' => $soon, 'ends_at' => $soon->copy()->addHours(2)]);

        $from = now()->addDays(5)->format('Y-m-d');
        $to = now()->addDays(20)->format('Y-m-d');

        $this->get("/items?category=karting&date_from={$from}&date_to={$to}")
            ->assertSee('Картинг скоро')
            ->assertDontSee('Картинг пізніше')
            ->assertDontSee('Дрифт скоро');
    }

    public function test_finished_filter_shows_only_finished_heats(): void
    {
        Item::factory()->create(['title' => 'Майбутній заїзд']);
        $older = Item::factory()->create(['starts_at' => now()->subDays(30), 'ends_at' => now()->subDays(30)->addHours(3)]);
        $recent = Item::factory()->past()->create(['title' => 'Минулий заїзд']);
        Item::factory()->past()->archived()->create(['title' => 'Архівний минулий']);

        // Лише опубліковані, що вже закінчились, від найсвіжішого
        $this->get('/items?category=finished')
            ->assertOk()
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$recent->id, $older->id])
            ->assertSee('Завершено');
    }

    public function test_catalog_shows_nine_items_per_page(): void
    {
        Item::factory()->count(10)->create();

        $this->get('/items')->assertViewHas('items', fn ($items) => $items->count() === 9 && $items->total() === 10);
        $this->get('/items?page=2')->assertViewHas('items', fn ($items) => $items->count() === 1);
    }

    public function test_nothing_found_message(): void
    {
        Item::factory()->create();

        $this->get('/items?q=такого-немає')->assertSee('нічого не знайдено');
    }

    public function test_missing_item_returns_404(): void
    {
        $this->get('/items/999999')->assertNotFound();
    }

    public function test_draft_is_hidden_from_guests(): void
    {
        $draft = Item::factory()->draft()->create();

        $this->get("/items/{$draft->id}")->assertNotFound();
    }
}
