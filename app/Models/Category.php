<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory; // фабрика для тестів: Category::factory()

    protected $fillable = ['name', 'slug'];

    // Категорія містить багато заїздів
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}