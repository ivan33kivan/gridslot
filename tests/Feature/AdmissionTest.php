<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Етап 13: допуск учасників. Гонщик подає заявку, адміністратор допускає або відхиляє.
class AdmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_application_is_pending(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user)->post("/items/{$item->id}/apply")->assertSessionHas('success');

        $application = Application::first();
        $this->assertSame('active', $application->status);
        $this->assertSame('pending', $application->admission);
        $this->assertNull($application->admission_decided_at);

        $this->actingAs($user)->get("/items/{$item->id}")->assertSee('На розгляді');
    }

    public function test_admin_admits_pending_application(): void
    {
        $admin = User::factory()->admin()->create();
        $application = Application::factory()->create();

        $this->actingAs($admin)->get("/admin/items/{$application->item_id}")->assertSee('Допустити');

        $this->actingAs($admin)->patch("/admin/applications/{$application->id}/admit")
            ->assertSessionHas('success');

        $application->refresh();
        $this->assertTrue($application->isAdmitted());
        $this->assertSame('active', $application->status); // місце й далі зайняте
        $this->assertNotNull($application->admission_decided_at);

        // Допустити вдруге не можна: допускають лише заявку на розгляді
        $this->actingAs($admin)->patch("/admin/applications/{$application->id}/admit")
            ->assertSessionHas('error', 'Допустити можна лише заявку, яка ще на розгляді.');

        $this->actingAs($application->user)->get("/items/{$application->item_id}")->assertSee('Допущено');
    }

    public function test_reject_frees_place_and_saves_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['capacity' => 2]);
        $pending = Application::factory()->for($item)->create();
        $admitted = Application::factory()->admitted()->for($item)->create();
        $this->assertSame(0, $item->fresh()->free_places);

        // Відхилити можна і заявку на розгляді, і вже допущену
        $this->actingAs($admin)->patch("/admin/applications/{$pending->id}/reject", ['reason' => 'Немає шолома'])
            ->assertSessionHas('success');
        $this->actingAs($admin)->patch("/admin/applications/{$admitted->id}/reject", ['reason' => ''])
            ->assertSessionHas('success');

        $pending->refresh();
        $this->assertSame('cancelled', $pending->status);
        $this->assertTrue($pending->isRejected());
        $this->assertSame('Немає шолома', $pending->admission_note);
        $this->assertNotNull($pending->admission_decided_at);
        $this->assertNull($admitted->fresh()->admission_note); // причина необов'язкова

        $this->assertSame(2, $item->fresh()->free_places);
    }

    public function test_reject_reason_is_limited_to_255_characters(): void
    {
        $admin = User::factory()->admin()->create();
        $application = Application::factory()->create();

        $this->actingAs($admin)->patch("/admin/applications/{$application->id}/reject", ['reason' => str_repeat('а', 256)])
            ->assertSessionHasErrors(['reason' => 'Причина відхилення не може бути довшою за 255 символів.']);

        $this->assertTrue($application->fresh()->isPending());
    }

    public function test_rejected_user_cannot_apply_again(): void
    {
        $application = Application::factory()->rejected('Не вказано штурмана')->create();
        $user = $application->user;

        $this->actingAs($user)->get("/items/{$application->item_id}")
            ->assertSee('Адміністратор відхилив вашу заявку на цей заїзд.')
            ->assertSee('Не вказано штурмана')
            ->assertDontSee('Подати заявку');

        $this->actingAs($user)->post("/items/{$application->item_id}/apply")
            ->assertSessionHas('error', 'Адміністратор відхилив вашу заявку на цей заїзд.');

        $application->refresh();
        $this->assertSame('cancelled', $application->status);
        $this->assertTrue($application->isRejected());
        $this->assertSame(1, Application::count());

        // У кабінеті видно причину, а кнопки «Подати знову» немає
        $this->actingAs($user)->get('/cabinet')
            ->assertSee('Не вказано штурмана')
            ->assertDontSee(route('applications.store', $application->item_id), false);
    }

    public function test_reapply_after_own_cancel_is_pending_again(): void
    {
        // Гонщика допустили, потім він сам скасував заявку
        $application = Application::factory()->admitted()->create();
        $user = $application->user;

        $this->actingAs($user)->patch("/applications/{$application->id}/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled', $application->fresh()->status);

        $this->actingAs($user)->post("/items/{$application->item_id}/apply")->assertSessionHas('success');

        $application->refresh();
        $this->assertSame('active', $application->status);
        $this->assertTrue($application->isPending()); // старий допуск не діє, заявка знову на розгляді
        $this->assertNull($application->admission_decided_at);
        $this->assertSame(1, Application::count());
    }

    public function test_regular_user_gets_403_on_admit_and_reject(): void
    {
        $application = Application::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->patch("/admin/applications/{$application->id}/admit")->assertForbidden();
        $this->actingAs($user)->patch("/admin/applications/{$application->id}/reject")->assertForbidden();

        // Власну заявку гонщик теж не може допустити
        $this->actingAs($application->user)->patch("/admin/applications/{$application->id}/admit")->assertForbidden();

        $this->assertTrue($application->fresh()->isPending());
    }

    public function test_decisions_are_forbidden_after_start_and_for_cancelled(): void
    {
        $admin = User::factory()->admin()->create();
        $started = Application::factory()->for(Item::factory()->past())->create();
        $cancelled = Application::factory()->cancelled()->create();

        $this->actingAs($admin)->patch("/admin/applications/{$started->id}/admit")
            ->assertSessionHas('error', 'Заїзд уже розпочався, рішення про допуск приймати пізно.');
        $this->actingAs($admin)->patch("/admin/applications/{$started->id}/reject")
            ->assertSessionHas('error', 'Заїзд уже розпочався, рішення про допуск приймати пізно.');

        $this->actingAs($admin)->patch("/admin/applications/{$cancelled->id}/admit")
            ->assertSessionHas('error', 'Заявку скасовано, рішення щодо неї прийняти не можна.');

        $this->assertTrue($started->fresh()->isPending());
        $this->assertSame('active', $started->fresh()->status);
        $this->assertTrue($cancelled->fresh()->isPending());
    }

    public function test_dashboard_counts_pending_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['title' => 'Заїзд із заявками']);
        Application::factory(2)->for($item)->create();
        Application::factory()->admitted()->for($item)->create();
        Application::factory()->for(Item::factory()->past())->create(); // рішення вже не прийняти, не рахуємо

        $this->actingAs($admin)->get('/admin')
            ->assertViewHas('counts', fn ($counts) => $counts['pending'] === 2)
            ->assertSee('Заявок на розгляді')
            ->assertSee('Заїзд із заявками');
    }
}
