<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    use HasFactory; // фабрика для тестів: Application::factory()

    // Поля допуску (admission, admission_note, admission_decided_at) сюди свідомо не входять:
    // їх змінюють лише контролери, присвоюючи напряму, щоб гонщик не міг допустити сам себе через запит.
    protected $fillable = ['user_id', 'item_id', 'status'];

    // Нова заявка одразу на розгляді (так само стоїть default у міграції)
    protected $attributes = [
        'admission' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'admission_decided_at' => 'datetime',
        ];
    }

    // Заявка належить користувачу
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Заявка належить заїзду
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // Адміністратор ще не прийняв рішення
    public function isPending(): bool
    {
        return $this->admission === 'pending';
    }

    // Гонщика допущено до заїзду
    public function isAdmitted(): bool
    {
        return $this->admission === 'admitted';
    }

    // Адміністратор відхилив заявку
    public function isRejected(): bool
    {
        return $this->admission === 'rejected';
    }
}
