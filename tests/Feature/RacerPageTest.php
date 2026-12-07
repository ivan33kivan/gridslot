<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Етап 15: публічна сторінка гонщика, профіль гонщика в налаштуваннях, досягнення
class RacerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_racer_page_shows_profile_and_stats(): void
    {
        $racer = User::factory()->create(['name' => 'Гонщик Тест', 'racing_number' => 27, 'city' => 'Київ', 'vehicle' => 'Mazda MX-5', 'bio' => "Перший рядок\nДругий рядок"]);
        Result::factory()->for($racer)->for(Item::factory()->past()->state(['title' => 'Минулий спринт']))->create(['position' => 1]);
        Result::factory()->for($racer)->for(Item::factory()->past())->create(['position' => 4]);

        $this->get("/racers/{$racer->id}")
            ->assertOk()
            ->assertSee('Гонщик Тест')
            ->assertSee('#27')
            ->assertSee('Київ')
            ->assertSee('Mazda MX-5')
            ->assertSee("Перший рядок\nДругий рядок", false) // переноси рядків збережені, виводяться через whitespace-pre-line
            ->assertSee('Минулий спринт')
            ->assertViewHas('stats', fn ($stats) => $stats['all']->races === 2 && $stats['all']->wins === 1
                && $stats['all']->podiums === 1 && $stats['all']->points === 37)
            ->assertViewHas('bestPosition', 1);
    }

    public function test_season_stats_use_the_leaderboard_season(): void
    {
        // Результат лише торік: сезоном має бути торішній рік, як у рейтингу, а не поточний
        $racer = User::factory()->create();
        $lastYear = now()->subYear()->setTime(10, 0);
        Result::factory()->for($racer)->for(Item::factory()->state(['starts_at' => $lastYear, 'ends_at' => $lastYear->copy()->addHours(3)]))
            ->create(['position' => 1]);

        $this->get("/racers/{$racer->id}")
            ->assertViewHas('season', $lastYear->year)
            ->assertViewHas('stats', fn ($stats) => $stats['season']->races === 1 && $stats['season']->points === 25);

        // Хтось інший проїхав заїзд цього року: новий сезон рейтингу, у торішнього переможця в ньому нуль.
        // Початок року, а не past(): 5 днів тому на початку січня був би ще торішній рік.
        $thisYear = now()->startOfYear()->setTime(10, 0);
        Result::factory()->for(User::factory())->for(Item::factory()->state(['starts_at' => $thisYear, 'ends_at' => $thisYear->copy()->addHours(3)]))
            ->create(['position' => 1]);

        $this->get("/racers/{$racer->id}")
            ->assertViewHas('season', now()->year)
            ->assertViewHas('stats', fn ($stats) => $stats['season']->races === 0 && $stats['all']->races === 1);
        $this->get('/leaderboard')->assertViewHas('season', now()->year);
    }

    public function test_hidden_page_is_404_for_others_but_opens_for_owner_and_admin(): void
    {
        $racer = User::factory()->create(['profile_public' => false]);

        $this->get("/racers/{$racer->id}")->assertNotFound();
        $this->actingAs(User::factory()->create())->get("/racers/{$racer->id}")->assertNotFound();

        $this->actingAs($racer)->get("/racers/{$racer->id}")->assertOk()->assertSee('Сторінка прихована');
        $this->actingAs(User::factory()->admin()->create())->get("/racers/{$racer->id}")->assertOk();
    }

    public function test_admin_has_no_racer_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get("/racers/{$admin->id}")->assertNotFound();
        $this->actingAs($admin)->get("/racers/{$admin->id}")->assertNotFound();
        $this->get('/racers/999')->assertNotFound();
    }

    public function test_email_and_birth_date_are_never_shown(): void
    {
        $racer = User::factory()->create(['email' => 'hidden-mail@gridslot.test', 'birth_date' => '1998-05-14', 'show_age' => true]);

        $this->get("/racers/{$racer->id}")
            ->assertOk()
            ->assertDontSee('hidden-mail@gridslot.test')
            ->assertDontSee('14.05.1998')
            ->assertDontSee('1998-05-14');
    }

    public function test_age_is_shown_only_when_allowed(): void
    {
        $racer = User::factory()->create(['birth_date' => now()->subYears(30)->subDays(10), 'show_age' => false]);

        $this->get("/racers/{$racer->id}")->assertDontSee('30 р.');

        $racer->update(['show_age' => true]);
        $this->get("/racers/{$racer->id}")->assertSee('30 р.');
    }

    public function test_taken_racing_number_fails_validation(): void
    {
        $first = User::factory()->create(['racing_number' => 27]);
        $second = User::factory()->create();

        $this->actingAs($second)->put('/cabinet/racer', ['racing_number' => 27])
            ->assertSessionHasErrors(['racing_number' => 'Цей номер уже взяв інший гонщик. Оберіть інший.']);
        $this->assertNull($second->fresh()->racing_number);

        // Власний номер зайнятим не вважається
        $this->actingAs($first)->put('/cabinet/racer', ['racing_number' => 27, 'profile_public' => '1'])->assertSessionHasNoErrors();
    }

    public function test_only_leader_can_choose_number_one(): void
    {
        $leader = User::factory()->create();
        $second = User::factory()->create();
        $item = Item::factory()->past()->create();
        Result::factory()->for($item)->for($leader)->create(['position' => 1]);
        Result::factory()->for($item)->for($second)->create(['position' => 2]);

        // Не лідер номер 1 обрати не може
        $this->actingAs($second)->put('/cabinet/racer', ['racing_number' => 1])
            ->assertSessionHasErrors(['racing_number' => 'Номер 1 може обрати лише лідер рейтингу сезону.']);

        // Лідер може
        $this->actingAs($leader)->put('/cabinet/racer', ['racing_number' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, $leader->fresh()->racing_number);

        // Другий гонщик виграє ще два заїзди і стає лідером
        foreach (Item::factory(2)->past()->create() as $won) {
            Result::factory()->for($won)->for($second)->create(['position' => 1]);
        }

        // Колишній лідер може зберегти профіль з номером 1, поки новий лідер його не забрав
        $this->actingAs($leader)->put('/cabinet/racer', ['racing_number' => 1, 'city' => 'Київ'])->assertSessionHasNoErrors();

        // Новий лідер забирає номер 1: у колишнього номер знімається
        $this->actingAs($second)->put('/cabinet/racer', ['racing_number' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, $second->fresh()->racing_number);
        $this->assertNull($leader->fresh()->racing_number);
    }

    public function test_first_win_achievement_appears_after_first_place(): void
    {
        $racer = User::factory()->create();
        Result::factory()->for($racer)->for(Item::factory()->past())->create(['position' => 2]);

        $earned = fn (string $title) => fn ($achievements) => $achievements->firstWhere('title', $title)->earned;

        $this->get("/racers/{$racer->id}")
            ->assertViewHas('achievements', $earned('Подіум'))
            ->assertViewHas('achievements', fn ($achievements) => ! $achievements->firstWhere('title', 'Перша перемога')->earned);

        Result::factory()->for($racer)->for(Item::factory()->past())->create(['position' => 1]);

        $this->get("/racers/{$racer->id}")->assertViewHas('achievements', $earned('Перша перемога'));
    }

    public function test_racer_profile_fields_are_saved(): void
    {
        $racer = User::factory()->create();

        // Галочку «публічна сторінка» знято: поле взагалі не надсилається і має стати false
        $this->actingAs($racer)->put('/cabinet/racer', [
            'racing_number' => 44,
            'city' => 'Дніпро',
            'vehicle' => 'Карт CRG',
            'bio' => 'Про себе',
            'birth_date' => '2000-01-15',
            'show_age' => '1',
        ])->assertRedirect('/cabinet/profile')->assertSessionHas('success');

        $racer->refresh();
        $this->assertSame(44, $racer->racing_number);
        $this->assertSame('Дніпро', $racer->city);
        $this->assertSame('Карт CRG', $racer->vehicle);
        $this->assertSame('2000-01-15', $racer->birth_date->format('Y-m-d'));
        $this->assertTrue($racer->show_age);
        $this->assertFalse($racer->profile_public);

        // Неправильні значення
        $this->actingAs($racer)->put('/cabinet/racer', [
            'racing_number' => 1000,
            'bio' => str_repeat('а', 501),
            'birth_date' => '1919-12-31',
        ])->assertSessionHasErrors([
            'racing_number' => 'Гоночний номер має бути від 1 до 999.',
            'bio' => 'Розповідь про себе не довша за 500 символів.',
            'birth_date' => 'Дата народження не може бути раніше 1920 року.',
        ]);

        $this->actingAs($racer)->put('/cabinet/racer', ['birth_date' => now()->addDay()->format('Y-m-d')])
            ->assertSessionHasErrors(['birth_date' => 'Дата народження має бути раніше сьогоднішньої.']);

        // В адміністратора профілю гонщика немає
        $this->actingAs(User::factory()->admin()->create())->put('/cabinet/racer', ['city' => 'Київ'])->assertForbidden();
    }

    public function test_leaderboard_links_only_public_pages(): void
    {
        $public = User::factory()->create(['name' => 'Відкритий Гонщик', 'racing_number' => 5]);
        $hidden = User::factory()->create(['name' => 'Прихований Гонщик', 'profile_public' => false]);
        $item = Item::factory()->past()->create();
        Result::factory()->for($item)->for($public)->create(['position' => 1]);
        Result::factory()->for($item)->for($hidden)->create(['position' => 2]);

        foreach (['/leaderboard', "/items/{$item->id}", '/'] as $url) {
            $this->get($url)
                ->assertSee(route('racers.show', $public), false)
                ->assertDontSee(route('racers.show', $hidden), false)
                ->assertSee('Прихований Гонщик');
        }

        $this->get('/leaderboard')->assertSee('#5');
    }
}
