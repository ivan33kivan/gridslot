<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    use HasFactory; // фабрика для тестів: Application::factory()

    protected $fillable = ['user_id', 'item_id', 'status'];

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
}