<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Подання і скасування заявок, ліміт місць, заборони
class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_applies_and_active_application_is_saved(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user)->post("/items/{$item->id}/apply")->assertSessionHas('success');

        $this->assertDatabaseHas('applications', ['user_id' => $user->id, 'item_id' => $item->id, 'status' => 'active']);
    }

    public function test_control_example_20_places_15_applications(): void
    {
        // 20 місць і 15 активних заявок: вільних 5, після подання ще однієї лишається 4
        $item = Item::factory()->create(['capacity' => 20]);
        Application::factory()->count(15)->for($item)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get("/items/{$item->id}")
            ->assertViewHas('item', fn ($shown) => $shown->free_places === 5);

        $this->actingAs($user)->post("/items/{$item->id}/apply")
            ->assertSessionHas('success', 'Заявку подано. Вільних місць лишилося: 4.');

        $this->assertSame(4, $item->fresh()->free_places);
    }

    public function test_second_application_is_not_created(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user)->post("/items/{$item->id}/apply");
        $this->actingAs($user)->post("/items/{$item->id}/apply")
            ->assertSessionHas('error', 'Ви вже подали заявку на цей заїзд.');

        $this->assertSame(1, Application::count());
    }

    public function test_cancel_frees_place_and_reapply_reactivates_same_record(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['capacity' => 5]);

        $this->actingAs($user)->post("/items/{$item->id}/apply");
        $application = Application::first();
        $this->assertSame(4, $item->fresh()->free_places);

        $this->actingAs($user)->patch("/applications/{$application->id}/cancel")
            ->assertSessionHas('success', 'Заявку скасовано, місце звільнено.');
        $this->assertSame('cancelled', $application->fresh()->status);
        $this->assertSame(5, $item->fresh()->free_places);

        // Повторне подання: та сама заявка знову активна, нового запису немає
        $this->actingAs($user)->post("/items/{$item->id}/apply");
        $this->assertSame('active', $application->fresh()->status);
        $this->assertSame(1, Application::count());
    }

    public function test_full_item_blocks_new_applications(): void
    {
        $item = Item::factory()->create(['capacity' => 2]);
        Application::factory()->count(2)->for($item)->create();

        $this->actingAs(User::factory()->create())->post("/items/{$item->id}/apply")
            ->assertSessionHas('error', 'Вільних місць немає, подати заявку неможливо.');

        $this->assertSame(2, $item->applications()->count());
    }

    public function test_cannot_apply_to_draft_archived_or_started_item(): void
    {
        $user = User::factory()->create();

        foreach ([Item::factory()->draft()->create(), Item::factory()->archived()->create(), Item::factory()->past()->create()] as $item) {
            $this->actingAs($user)->post("/items/{$item->id}/apply")->assertSessionHas('error');
        }

        $this->assertSame(0, Application::count());
    }

    public function test_guest_cannot_apply(): void
    {
        $item = Item::factory()->create();

        $this->post("/items/{$item->id}/apply")->assertRedirect('/login');

        $this->assertSame(0, Application::count());
    }

    public function test_user_cannot_cancel_someone_elses_application(): void
    {
        $application = Application::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch("/applications/{$application->id}/cancel")
            ->assertForbidden();

        $this->assertSame('active', $application->fresh()->status);
    }

    public function test_application_to_archived_item_cannot_be_cancelled(): void
    {
        // Заявку подали, поки заїзд був опублікований, потім адміністратор переніс його в архів
        $application = Application::factory()->for(Item::factory()->archived())->create();

        $this->actingAs($application->user)->get("/items/{$application->item_id}")
            ->assertSee('Заїзд в архіві, заявку на нього вже не можна скасувати.')
            ->assertDontSee('Скасувати заявку');

        $this->actingAs($application->user)
            ->patch("/applications/{$application->id}/cancel")
            ->assertSessionHas('error', 'Заїзд в архіві, заявку на нього вже не можна скасувати.');

        $this->assertSame('active', $application->fresh()->status);

        // У кабінеті така заявка йде в історію, без кнопки скасування
        $this->actingAs($application->user)->get('/cabinet')
            ->assertViewHas('upcoming', fn ($upcoming) => $upcoming->isEmpty())
            ->assertViewHas('history', fn ($history) => $history->count() === 1)
            ->assertDontSee(route('applications.cancel', $application), false);
    }

    public function test_item_page_shows_cancel_button_instead_of_apply(): void
    {
        $application = Application::factory()->create();

        $this->actingAs($application->user)->get("/items/{$application->item_id}")
            ->assertSee('Скасувати заявку')
            ->assertDontSee('Подати заявку');
    }
}
