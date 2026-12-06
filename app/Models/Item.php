<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Item extends Model
{
    use HasFactory; // фабрика для тестів: Item::factory()

    protected $fillable = [
        'category_id', 'created_by', 'title', 'description',
        'starts_at', 'ends_at', 'capacity', 'image_path', 'status',
    ];

    // Дати з бази одразу перетворюються на об'єкти Carbon (format, isPast тощо)
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    // ---------- Зв'язки ----------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Автор заїзду. Колонка називається created_by, тому вказуємо її явно.
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    // Тільки активні заявки: скасовані місця не займають
    public function activeApplications(): HasMany
    {
        return $this->applications()->where('status', 'active');
    }

    // Учасники заїзду: допущені адміністратором і з активною заявкою. Лише вони можуть мати результат.
    public function admittedApplications(): HasMany
    {
        return $this->activeApplications()->where('admission', 'admitted');
    }

    // Результати заїзду (місця і кола)
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    // Чи можна вносити результати: заїзд уже закінчився і він опублікований або в архіві
    public function acceptsResults(): bool
    {
        return $this->ends_at->isPast() && in_array($this->status, ['published', 'archived'], true);
    }

    // ---------- Готові умови для запитів ----------

    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('starts_at', '>', now());
    }

    // Рахує активні заявки одним запитом для всього списку (поле active_count)
    public function scopeWithActiveCount(Builder $query): void
    {
        $query->withCount(['applications as active_count' => fn (Builder $q) => $q->where('status', 'active')]);
    }

    // ---------- Обчислювані поля ----------

    // Кількість активних заявок. Якщо її вже порахував withActiveCount, беремо готову, інакше окремий запит.
    protected function activeCount(): Attribute
    {
                // shouldCache: рахуємо один раз на запит, навіть якщо шаблон звертається до поля кілька разів
        return Attribute::get(fn ($value) => (int) ($value ?? $this->activeApplications()->count()))->shouldCache();
    }

    // Вільні місця = місткість мінус активні заявки
    protected function freePlaces(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->capacity - $this->active_count));
    }

    // Адреса фото для тегу <img> (/storage/items/...) або null, якщо фото немає.
    // Файл лежить на диску public, у браузер він потрапляє через посилання public/storage.
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? Storage::disk('public')->url($this->image_path) : null);
    }
}