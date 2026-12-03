<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Адмінпанель: CRUD заїздів, публікація, архів, видалення, валідація і фото
class AdminItemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Фото пишуться в тимчасовий «диск», справжня папка storage не змінюється
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    // Правильні дані форми заїзду; потрібні поля можна замінити
    private function formData(array $changes = []): array
    {
        $start = now()->addDays(10)->setTime(10, 0);

        return array_merge([
            'title' => 'Новий тестовий заїзд',
            'description' => 'Опис нового заїзду, довший за двадцять символів.',
            'category_id' => Category::factory()->create()->id,
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->addHours(3)->format('Y-m-d\TH:i'),
            'capacity' => 12,
        ], $changes);
    }

    public function test_admin_creates_item_with_photo(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/items', $this->formData(['image' => UploadedFile::fake()->image('track.jpg')]))
            ->assertRedirect();

        $item = Item::first();

        $this->assertSame('Новий тестовий заїзд', $item->title);
        $this->assertSame('draft', $item->status); // новий заїзд спершу чернетка
        $this->assertSame($this->admin->id, $item->created_by);
        Storage::disk('public')->assertExists($item->image_path);

        $this->actingAs($this->admin)->get('/admin/items')->assertSee('Новий тестовий заїзд');
    }

    public function test_wrong_data_is_rejected_with_messages(): void
    {
        $this->actingAs($this->admin)->post('/admin/items', [
            'title' => 'abc',
            'description' => 'короткий',
            'category_id' => 999,
            'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->subDays(2)->format('Y-m-d\TH:i'),
            'capacity' => 0,
        ])->assertSessionHasErrors([
            'title' => 'Назва занадто коротка: потрібно щонайменше 5 символів.',
            'description' => 'Опис занадто короткий: потрібно щонайменше 20 символів.',
            'category_id' => 'Такої категорії немає. Оберіть категорію зі списку.',
            'starts_at' => 'Початок заїзду має бути в майбутньому.',
            'ends_at' => 'Завершення має бути пізніше за початок.',
            'capacity' => 'Має бути хоча б одне місце.',
        ]);

        $this->actingAs($this->admin)->post('/admin/items', $this->formData(['capacity' => 10001]))
            ->assertSessionHasErrors(['capacity' => 'Місць може бути не більше 10000.']);

        $this->assertSame(0, Item::count());
    }

    public function test_photo_must_be_jpeg_png_or_webp_up_to_2_mb(): void
    {
        // Текстовий файл, перейменований на .jpg: тип визначається за вмістом
        $path = tempnam(sys_get_temp_dir(), 'gridslot');
        file_put_contents($path, 'це не картинка');
        $fakeJpg = new UploadedFile($path, 'photo.jpg', null, null, true);

        $cases = [
            [$fakeJpg, 'Підходять лише зображення JPEG, PNG або WebP.'],
            [UploadedFile::fake()->create('anim.gif', 10, 'image/gif'), 'Підходять лише зображення JPEG, PNG або WebP.'],
            [UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg'), 'Фото завелике: дозволено до 2 МБ.'],
        ];

        foreach ($cases as [$file, $message]) {
            $this->actingAs($this->admin)->post('/admin/items', $this->formData(['image' => $file]))
                ->assertSessionHasErrors(['image' => $message]);
        }

        $this->assertSame(0, Item::count());
    }

    public function test_admin_edits_item_and_replaces_photo(): void
    {
        $oldPhoto = UploadedFile::fake()->image('old.jpg')->store('items', 'public');
        $item = Item::factory()->create(['title' => 'Стара назва', 'image_path' => $oldPhoto]);

        // Форма редагування показує поточні значення
        $this->actingAs($this->admin)->get("/admin/items/{$item->id}/edit")->assertSee('value="Стара назва"', false);

        $this->actingAs($this->admin)
            ->put("/admin/items/{$item->id}", $this->formData(['title' => 'Нова назва', 'image' => UploadedFile::fake()->image('new.png')]))
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('Нова назва', $item->title);
        Storage::disk('public')->assertMissing($oldPhoto); // старе фото видалено
        Storage::disk('public')->assertExists($item->image_path);

        // Фото видно в каталозі й на детальній сторінці
        $this->get('/items')->assertSee($item->image_url, false);
        $this->get("/items/{$item->id}")->assertSee($item->image_url, false);
    }

    public function test_past_item_keeps_dates_but_capacity_not_below_active_applications(): void
    {
        $item = Item::factory()->past()->create(['capacity' => 10]);
        Application::factory()->count(3)->for($item)->create();

        $unchanged = $this->formData([
            'category_id' => $item->category_id,
            'starts_at' => $item->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $item->ends_at->format('Y-m-d\TH:i'),
            'capacity' => 3,
        ]);

        // Незмінені минулі дати зберегти можна
        $this->actingAs($this->admin)->put("/admin/items/{$item->id}", $unchanged)->assertSessionHasNoErrors();

        // Місць менше, ніж активних заявок, не можна
        $this->actingAs($this->admin)->put("/admin/items/{$item->id}", array_merge($unchanged, ['capacity' => 2]))
            ->assertSessionHasErrors(['capacity' => 'Активних заявок на цей заїзд: 3. Місць не може бути менше.']);

        // Змінити дату на іншу минулу не можна
        $this->actingAs($this->admin)->put("/admin/items/{$item->id}", array_merge($unchanged, ['starts_at' => now()->subDays(6)->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors(['starts_at' => 'Початок заїзду має бути в майбутньому.']);
    }

    public function test_publish_and_archive(): void
    {
        $item = Item::factory()->draft()->create(['title' => 'Заїзд для публікації']);

        // Перевіряємо сам список заїздів у каталозі: flash-повідомлення теж містить назву
        $catalogHasItem = fn ($items) => $items->contains('id', $item->id);

        $this->actingAs($this->admin)->patch("/admin/items/{$item->id}/publish");
        $this->assertSame('published', $item->fresh()->status);
        $this->get('/items')->assertViewHas('items', $catalogHasItem);

        $this->actingAs($this->admin)->patch("/admin/items/{$item->id}/archive");
        $this->assertSame('archived', $item->fresh()->status);
        $this->get('/items')->assertViewHas('items', fn ($items) => ! $catalogHasItem($items));
    }

    public function test_item_without_applications_is_deleted_with_photo(): void
    {
        $photo = UploadedFile::fake()->image('photo.jpg')->store('items', 'public');
        $item = Item::factory()->create(['image_path' => $photo]);

        $this->actingAs($this->admin)->delete("/admin/items/{$item->id}")->assertRedirect('/admin/items');

        $this->assertModelMissing($item);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_item_with_applications_cannot_be_deleted(): void
    {
        // Навіть одна скасована заявка забороняє видалення
        $item = Item::factory()->create();
        Application::factory()->cancelled()->for($item)->create();

        $this->actingAs($this->admin)->delete("/admin/items/{$item->id}")->assertSessionHas('error');

        $this->assertModelExists($item);
    }
}
