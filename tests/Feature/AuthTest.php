<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Реєстрація, вхід, вихід і доступ до захищених сторінок
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_always_creates_role_user(): void
    {
        // Навіть якщо підробити поле role у запиті, роль буде user
        $this->post('/register', [
            'name' => 'Новий Гонщик',
            'email' => 'new@gridslot.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'admin',
        ])->assertRedirect('/cabinet');

        $user = User::where('email', 'new@gridslot.test')->first();

        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('secret123', $user->password)); // у базі хеш, а не сам пароль
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validation(): void
    {
        User::factory()->create(['email' => 'taken@gridslot.test']);

        $this->post('/register', [
            'name' => '',
            'email' => 'taken@gridslot.test',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertSessionHasErrors([
            'name' => "Вкажіть ім'я.",
            'email' => 'Користувач із таким email уже зареєстрований.',
            'password' => 'Пароль має містити щонайменше 8 символів.',
        ]);

        $this->assertGuest();
    }

    public function test_user_logs_in_and_gets_to_cabinet(): void
    {
        $user = User::factory()->create(['email' => 'racer@gridslot.test']);

        $this->post('/login', ['email' => 'racer@gridslot.test', 'password' => 'password'])
            ->assertRedirect('/cabinet');

        $this->assertAuthenticatedAs($user);
        $this->get('/cabinet')->assertOk();
    }

    public function test_admin_logs_in_and_gets_to_admin_panel(): void
    {
        User::factory()->admin()->create(['email' => 'boss@gridslot.test']);

        $this->post('/login', ['email' => 'boss@gridslot.test', 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'racer@gridslot.test']);

        $this->post('/login', ['email' => 'racer@gridslot.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Неправильний email або пароль.']);

        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['/cabinet', '/admin', '/admin/items', '/admin/stats'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_regular_user_gets_403_in_admin_panel(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        foreach (['/admin', '/admin/items', '/admin/items/create', "/admin/items/{$item->id}/edit", '/admin/stats'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        // Заборонені і самі дії, а не лише сторінки
        $this->actingAs($user)->post('/admin/items', [])->assertForbidden();
        $this->actingAs($user)->delete("/admin/items/{$item->id}")->assertForbidden();
        $this->assertModelExists($item);
    }

    public function test_admin_opens_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create();

        foreach (['/admin', '/admin/items', '/admin/items/create', "/admin/items/{$item->id}", "/admin/items/{$item->id}/edit", '/admin/stats'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
