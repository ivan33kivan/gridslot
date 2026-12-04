<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Профіль гонщика в адмінці (/admin/users/{user}) і картка при наведенні на ім'я
class RacerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_racer_profile_with_counts_and_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $racer = User::factory()->create(['name' => 'Петро Гонщик']);

        // Завершений заїзд із допуском, майбутній, власне скасування і відхилення
        Application::factory()->admitted()->for($racer)->for(Item::factory()->past()->state(['title' => 'Минулий заїзд']))->create();
        Application::factory()->for($racer)->for(Item::factory()->state(['title' => 'Майбутній заїзд']))->create();
        Application::factory()->cancelled()->for($racer)->create();
        Application::factory()->rejected('Немає шолома')->for($racer)->create();

        $this->actingAs($admin)->get("/admin/users/{$racer->id}")
            ->assertOk()
            ->assertSee('Петро Гонщик')
            ->assertSee($racer->email)
            ->assertSeeInOrder(['Майбутній заїзд', 'Минулий заїзд']) // пізніші заїзди першими
            ->assertSee('Немає шолома')
            ->assertViewHas('user', fn ($user) => $user->finished_races_count === 1
                && $user->upcoming_count === 1
                && $user->self_cancelled_count === 1
                && $user->rejected_count === 1
                && $user->applications_count === 4);
    }

    public function test_profile_is_only_for_admin(): void
    {
        $racer = User::factory()->create();

        $this->get("/admin/users/{$racer->id}")->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get("/admin/users/{$racer->id}")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/users/999')->assertNotFound();
    }

    public function test_item_page_links_racer_name_to_profile_with_hover_card(): void
    {
        $admin = User::factory()->admin()->create();
        $application = Application::factory()->create();

        $this->actingAs($admin)->get("/admin/items/{$application->item_id}")
            ->assertSee(route('admin.users.show', $application->user), false)
            ->assertSee('data-user-card-popup', false)
            ->assertSee('Записаний на майбутні');
    }
}
