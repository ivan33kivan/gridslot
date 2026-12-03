<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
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
        ];
    }
    
    // Роль за замовчуванням для нового об'єкта ще до збереження в базу
    protected $attributes = [
        'role' => 'user',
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

    // Чи є користувач адміністратором
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
