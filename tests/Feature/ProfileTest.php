<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Налаштування профілю (ім'я, email, аватарка, пароль) і розподіл заявок у кабінеті
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_opens_only_after_login(): void
    {
        $this->get('/cabinet/profile')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/cabinet/profile')->assertOk();
    }

    public function test_user_changes_name_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/cabinet/profile', ['name' => 'Нове Ім\'я', 'email' => 'new@gridslot.test'])
            ->assertRedirect('/cabinet/profile')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Нове Ім\'я', $user->name);
        $this->assertSame('new@gridslot.test', $user->email);
        $this->assertSame('user', $user->role); // роль від цього не змінюється
    }

    public function test_email_of_another_user_is_rejected_but_own_is_fine(): void
    {
        User::factory()->create(['email' => 'taken@gridslot.test']);
        $user = User::factory()->create(['email' => 'me@gridslot.test']);

        $this->actingAs($user)->put('/cabinet/profile', ['name' => $user->name, 'email' => 'taken@gridslot.test'])
            ->assertSessionHasErrors(['email' => 'Цей email уже використовує інший користувач.']);

        $this->actingAs($user)->put('/cabinet/profile', ['name' => $user->name, 'email' => 'me@gridslot.test'])
            ->assertSessionHasNoErrors();
    }

    public function test_avatar_upload_replace_and_remove(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $data = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->put('/cabinet/profile', $data + ['avatar' => UploadedFile::fake()->image('me.jpg')]);
        $first = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($first);

        // Нова аватарка замінює стару, старий файл видаляється
        $this->actingAs($user)->put('/cabinet/profile', $data + ['avatar' => UploadedFile::fake()->image('me2.png')]);
        $second = $user->fresh()->avatar_path;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // Аватарку видно в меню
        $this->actingAs($user->fresh())->get('/')->assertSee($user->fresh()->avatar_url, false);

        $this->actingAs($user)->delete('/cabinet/avatar')->assertRedirect('/cabinet/profile');
        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_avatar_must_be_an_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->put('/cabinet/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['avatar' => 'Підходять лише зображення JPEG, PNG або WebP.']);

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_password_change_needs_current_password(): void
    {
        $user = User::factory()->create(); // пароль фабрики: password

        $this->actingAs($user)->put('/cabinet/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasErrors(['current_password' => 'Поточний пароль неправильний.']);

        $this->actingAs($user)->put('/cabinet/password', [
            'current_password' => 'password',
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));
    }

    public function test_cabinet_splits_upcoming_and_history(): void
    {
        $user = User::factory()->create();

        Application::factory()->for($user)->for(Item::factory()->state(['title' => 'Майбутній заїзд']))->create();
        Application::factory()->for($user)->for(Item::factory()->past()->state(['title' => 'Минулий заїзд']))->create();
        Application::factory()->cancelled()->for($user)->for(Item::factory()->state(['title' => 'Скасований заїзд']))->create();

        $this->actingAs($user)->get('/cabinet')
            ->assertSeeInOrder(['Найближчий заїзд', 'Майбутній заїзд', 'Майбутні заїзди', 'Історія'])
            ->assertViewHas('upcoming', fn ($upcoming) => $upcoming->pluck('item.title')->all() === ['Майбутній заїзд'])
            ->assertViewHas('history', fn ($history) => $history->count() === 2)
            ->assertSee('Подати знову'); // скасовану заявку на майбутній заїзд можна подати знову
    }
}
