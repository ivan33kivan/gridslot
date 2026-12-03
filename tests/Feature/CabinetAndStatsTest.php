<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Особистий кабінет і сторінка статистики
class CabinetAndStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cabinet_shows_only_own_applications(): void
    {
        $mine = Application::factory()->for(Item::factory()->state(['title' => 'Мій заїзд']))->create();
        Application::factory()->for(Item::factory()->state(['title' => 'Чужий заїзд']))->create();

        $this->actingAs($mine->user)->get('/cabinet')
            ->assertOk()
            ->assertSee($mine->user->name)
            ->assertSee($mine->user->email)
            ->assertSee('Мій заїзд')
            ->assertDontSee('Чужий заїзд');
    }

    public function test_empty_cabinet_message(): void
    {
        $this->actingAs(User::factory()->create())->get('/cabinet')
            ->assertSee('Ви ще не подали жодної заявки.');
    }

    public function test_stats_match_database(): void
    {
        $admin = User::factory()->admin()->create();

        $popular = Item::factory()->for($admin, 'author')->create(['title' => 'Популярний заїзд']);
        $quiet = Item::factory()->for($admin, 'author')->create(['title' => 'Тихий заїзд']);
        Item::factory()->for($admin, 'author')->draft()->create(['title' => 'Чернетка без заявок']);

        Application::factory()->count(3)->for($popular)->create();
        Application::factory()->for($quiet)->create();
        Application::factory()->cancelled()->for($quiet)->create();

        // 3 заїзди, 2 опубліковані, 5 гонщиків (кожна заявка створила свого), 4 активні заявки
        $this->actingAs($admin)->get('/admin/stats')
            ->assertViewHas('stats', ['items' => 3, 'published' => 2, 'users' => 5, 'applications' => 4])
            ->assertViewHas('top', fn ($top) => $top->pluck('title')->all() === ['Популярний заїзд', 'Тихий заїзд']);
    }
}
