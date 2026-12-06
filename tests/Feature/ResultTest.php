<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\Item;
use App\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Етап 14: результати заїздів (адмінка) і рейтинг гонщиків (публічна частина)
class ResultTest extends TestCase
{
    use RefreshDatabase;

    // Завершений заїзд і $count допущених учасників
    private function finishedItemWith(int $count): array
    {
        $item = Item::factory()->past()->create();
        $users = User::factory($count)->create();

        foreach ($users as $user) {
            Application::factory()->admitted()->for($item)->for($user)->create();
        }

        return [$item, $users];
    }

    public function test_admin_enters_and_updates_results_after_finish(): void
    {
        $admin = User::factory()->admin()->create();
        [$item, $users] = $this->finishedItemWith(3);

        $this->actingAs($admin)->get("/admin/items/{$item->id}/results")
            ->assertOk()
            ->assertSee($users[0]->name);

        $this->actingAs($admin)->put("/admin/items/{$item->id}/results", ['results' => [
            $users[0]->id => ['position' => 2, 'best_lap' => '1:23.456'],
            $users[1]->id => ['position' => 1, 'best_lap' => '1:22.900'],
            $users[2]->id => ['position' => '', 'best_lap' => ''], // не фінішував
        ]])->assertRedirect("/admin/items/{$item->id}/results")->assertSessionHas('success');

        $second = Result::where('user_id', $users[0]->id)->first();
        $this->assertSame(2, $second->position);
        $this->assertSame(83456, $second->best_lap_ms); // 1:23.456 у мілісекундах
        $this->assertSame('1:23.456', $second->best_lap);
        $this->assertSame(18, $second->points);
        $this->assertNull(Result::where('user_id', $users[2]->id)->first()->position);

        // Повторне збереження: перші двоє міняються місцями, unique(item_id, position) цьому не заважає
        $this->actingAs($admin)->put("/admin/items/{$item->id}/results", ['results' => [
            $users[0]->id => ['position' => 1, 'best_lap' => '1:23.456'],
            $users[1]->id => ['position' => 2, 'best_lap' => '1:22.900'],
            $users[2]->id => ['position' => 3, 'best_lap' => ''],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(3, Result::count());
        $this->assertSame(1, Result::where('user_id', $users[0]->id)->value('position'));
        $this->assertSame(25, Result::where('user_id', $users[0]->id)->first()->points);
    }

    public function test_results_are_forbidden_before_finish(): void
    {
        $admin = User::factory()->admin()->create();
        $upcoming = Application::factory()->admitted()->create(); // заїзд фабрики ще попереду

        $this->actingAs($admin)->get("/admin/items/{$upcoming->item_id}/results")
            ->assertRedirect("/admin/items/{$upcoming->item_id}")
            ->assertSessionHas('error');

        $this->actingAs($admin)->put("/admin/items/{$upcoming->item_id}/results", ['results' => [
            $upcoming->user_id => ['position' => 1, 'best_lap' => '1:00.000'],
        ]])->assertSessionHas('error');

        // Чернетка навіть у минулому результатів не приймає
        $draft = Item::factory()->past()->draft()->create();
        $this->actingAs($admin)->get("/admin/items/{$draft->id}/results")->assertSessionHas('error');

        $this->assertSame(0, Result::count());
    }

    public function test_not_admitted_racer_cannot_get_result(): void
    {
        $admin = User::factory()->admin()->create();
        [$item, $users] = $this->finishedItemWith(1);
        $pending = Application::factory()->for($item)->create(); // на розгляді, не допущений
        $stranger = User::factory()->create();                  // взагалі без заявки

        $this->actingAs($admin)->put("/admin/items/{$item->id}/results", ['results' => [
            $users[0]->id => ['position' => 1],
            $pending->user_id => ['position' => 2],
            $stranger->id => ['position' => 3],
        ]])->assertSessionHasNoErrors();

        // Сервер відкинув рядки недопущених: результат лише в учасника
        $this->assertSame([$users[0]->id], Result::pluck('user_id')->all());
    }

    public function test_duplicate_position_and_bad_values_fail_validation(): void
    {
        $admin = User::factory()->admin()->create();
        [$item, $users] = $this->finishedItemWith(2);

        $this->actingAs($admin)->put("/admin/items/{$item->id}/results", ['results' => [
            $users[0]->id => ['position' => 1],
            $users[1]->id => ['position' => 1],
        ]])->assertSessionHasErrors(["results.{$users[1]->id}.position" => 'Це місце вже вказане в іншого учасника.']);

        $this->actingAs($admin)->put("/admin/items/{$item->id}/results", ['results' => [
            $users[0]->id => ['position' => 5, 'best_lap' => '83.456'],
        ]])->assertSessionHasErrors([
            "results.{$users[0]->id}.position" => 'Місце має бути від 1 до 2.',
            "results.{$users[0]->id}.best_lap" => 'Час кола вводьте у форматі хв:сс.ммм, наприклад 1:23.456.',
        ]);

        $this->assertSame(0, Result::count());
    }

    public function test_regular_user_gets_403_on_results(): void
    {
        [$item, $users] = $this->finishedItemWith(1);

        $this->actingAs($users[0])->get("/admin/items/{$item->id}/results")->assertForbidden();
        $this->actingAs($users[0])->put("/admin/items/{$item->id}/results", ['results' => [
            $users[0]->id => ['position' => 1],
        ]])->assertForbidden();

        $this->assertSame(0, Result::count());
    }

    public function test_leaderboard_counts_points_correctly(): void
    {
        $a = User::factory()->create(['name' => 'Гонщик А']);
        $b = User::factory()->create(['name' => 'Гонщик Б']);
        $c = User::factory()->create(['name' => 'Гонщик В']);
        [$first, $second] = Item::factory(2)->past()->create();

        Result::factory()->for($first)->for($a)->create(['position' => 1]);     // 25
        Result::factory()->for($first)->for($b)->create(['position' => 2]);     // 18
        Result::factory()->for($second)->for($a)->create(['position' => 3]);    // 15
        Result::factory()->for($second)->for($b)->create(['position' => null]); // не фінішував: 0
        Result::factory()->for($second)->for($c)->create(['position' => 11]);   // нижче десятого: 0

        // [ім'я, очки, заїздів, перемог, подіумів]
        $this->get('/leaderboard')
            ->assertOk()
            ->assertViewHas('standings', fn ($standings) => $standings
                ->map(fn ($row) => [$row->user->name, $row->points, $row->races, $row->wins, $row->podiums])
                ->all() === [['Гонщик А', 40, 2, 1, 2], ['Гонщик Б', 18, 2, 0, 1], ['Гонщик В', 0, 1, 0, 0]])
            ->assertSeeInOrder(['Гонщик А', '40', 'Гонщик Б', '18']);

        // Кабінет показує ту саму суму очок
        $this->actingAs($a)->get('/cabinet')
            ->assertSee('Мої результати')
            ->assertViewHas('results', fn ($results) => $results->sum('points') === 40);
    }

    public function test_leaderboard_filters_by_category_and_season(): void
    {
        $karting = Category::factory()->create(['slug' => 'karting']);
        $drift = Category::factory()->create(['slug' => 'drift']);
        $lastYearStart = now()->subYear()->subDays(5);

        $kartingNow = Item::factory()->past()->for($karting)->create();
        $driftNow = Item::factory()->past()->for($drift)->create();
        $kartingOld = Item::factory()->for($karting)->create(['starts_at' => $lastYearStart, 'ends_at' => $lastYearStart->copy()->addHours(3)]);

        Result::factory()->for($kartingNow)->for(User::factory()->state(['name' => 'Картингіст']))->create(['position' => 1]);
        Result::factory()->for($driftNow)->for(User::factory()->state(['name' => 'Дрифтер']))->create(['position' => 2]);
        Result::factory()->for($kartingOld)->for(User::factory()->state(['name' => 'Торішній']))->create(['position' => 2]);

        $names = fn (array $expected) => fn ($standings) => $standings->pluck('user.name')->all() === $expected;
        $thisYear = $kartingNow->starts_at->year;

        // За замовчуванням останній сезон із результатами
        $this->get('/leaderboard')
            ->assertViewHas('season', $thisYear)
            ->assertViewHas('standings', $names(['Картингіст', 'Дрифтер']));

        $this->get('/leaderboard?category=karting')->assertViewHas('standings', $names(['Картингіст']));
        $this->get('/leaderboard?season=' . $lastYearStart->year)->assertViewHas('standings', $names(['Торішній']));
        $this->get('/leaderboard?season=all&category=karting')
            ->assertViewHas('standings', $names(['Картингіст', 'Торішній']))
            ->assertViewHas('records', fn ($records) => $records->count() === 2); // рекорди фільтруються так само

        // Зіпсований параметр ігнорується
        $this->get('/leaderboard?season=abc')->assertOk()->assertViewHas('season', $thisYear);
    }

    public function test_racer_email_is_not_shown_on_public_pages(): void
    {
        $racer = User::factory()->create(['name' => 'Публічний Гонщик', 'email' => 'secret-racer@gridslot.test']);
        $item = Item::factory()->past()->create();
        Result::factory()->for($item)->for($racer)->create(['position' => 1]);

        foreach (['/', '/leaderboard', "/items/{$item->id}"] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Публічний Гонщик')
                ->assertDontSee('secret-racer@gridslot.test');
        }
    }
}
