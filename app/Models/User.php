<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Поля профілю гонщика користувач редагує сам, тому вони тут. role і avatar_path лишаються поза Fillable.
#[Fillable([
    'name', 'email', 'password',
    'racing_number', 'city', 'vehicle', 'bio', 'birth_date', 'show_age', 'profile_public',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'racing_number' => 'integer',
            'birth_date' => 'date',
            'show_age' => 'boolean',
            'profile_public' => 'boolean',
        ];
    }

    // Значення за замовчуванням для нового об'єкта ще до збереження в базу (такі самі, як default у міграціях)
    protected $attributes = [
        'role' => 'user',
        'show_age' => false,
        'profile_public' => true,
    ];

    // Заїзди, створені користувачем (для адміністратора)
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'created_by');
    }

    // Заявки користувача на заїзди
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    // Результати гонщика в завершених заїздах
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    // Чи є користувач адміністратором
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Лічильники гонщика для адмінки (картка при наведенні і сторінка профілю).
    // withCount рахує все підзапитами в тому ж запиті, тому для списку гонщиків це один запит, а не по одному на кожного.
    public function scopeWithRacingStats(Builder $query): void
    {
        $query->withCount([
            'applications',
            // Досвід: допущений, заявку не скасовано, заїзд уже закінчився
            'applications as finished_races_count' => fn (Builder $q) => $q
                ->where('status', 'active')
                ->where('admission', 'admitted')
                ->whereRelation('item', 'ends_at', '<', now()),
            // Записаний зараз: активні заявки на заїзди, які ще не почалися
            'applications as upcoming_count' => fn (Builder $q) => $q
                ->where('status', 'active')
                ->whereRelation('item', 'starts_at', '>', now()),
            // Скасував сам (відхилені адміністратором сюди не входять)
            'applications as self_cancelled_count' => fn (Builder $q) => $q
                ->where('status', 'cancelled')
                ->where('admission', '!=', 'rejected'),
            'applications as rejected_count' => fn (Builder $q) => $q->where('admission', 'rejected'),
        ]);
    }

    // Адреса аватарки для тегу <img> або null, якщо користувач її не завантажив
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null);
    }

    // Ініціали для заглушки замість аватарки: «Олександр Коваль» → «ОК»
    protected function initials(): Attribute
    {
        return Attribute::get(fn () => mb_strtoupper(
            Str::of($this->name)->explode(' ')->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')
        ));
    }

    // ---------- Профіль гонщика (етап 15) ----------

    // Повних років з дати народження або null, якщо дату не вказано
    protected function age(): Attribute
    {
        return Attribute::get(fn () => $this->birth_date?->age);
    }

    // «грудня 2026» для рядка «У спільноті з ...». Контекст 'D MMMM' дає місяць у родовому відмінку.
    protected function memberSince(): Attribute
    {
        return Attribute::get(function () {
            $date = $this->created_at->locale('uk');

            return $date->getTranslatedMonthName('D MMMM') . ' ' . $date->year;
        });
    }

    // Чи має гонщик публічну сторінку, на яку можна ставити посилання.
    // В адміністратора сторінки гонщика немає взагалі.
    public function hasPublicPage(): bool
    {
        return ! $this->isAdmin() && $this->profile_public;
    }

    // Хто може відкрити сторінку гонщика: публічну бачать усі, приховану лише власник і адміністратор
    public function racerPageVisibleTo(?User $viewer): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        return $this->profile_public || $viewer?->is($this) || $viewer?->isAdmin();
    }
}
