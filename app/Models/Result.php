<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Результат гонщика в одному заїзді: місце і найкраще коло
class Result extends Model
{
    use HasFactory; // фабрика для тестів: Result::factory()

    // Очки за місцями за системою Формули-1: 1 місце 25 очок, ..., 10 місце 1 очко, далі 0.
    // У базі очки не зберігаються: їх завжди рахують із місця, тож змінити систему можна в одному рядку.
    public const POINTS = [1 => 25, 2 => 18, 3 => 15, 4 => 12, 5 => 10, 6 => 8, 7 => 6, 8 => 4, 9 => 2, 10 => 1];

    protected $fillable = ['item_id', 'user_id', 'position', 'best_lap_ms'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'best_lap_ms' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Очки за місце. Не фінішував або місце нижче десятого: 0.
    protected function points(): Attribute
    {
        return Attribute::get(fn () => self::POINTS[$this->position] ?? 0);
    }

    // Найкраще коло рядком «1:23.456» або null, якщо часу немає
    protected function bestLap(): Attribute
    {
        return Attribute::get(fn () => $this->best_lap_ms === null ? null : self::formatLap($this->best_lap_ms));
    }

    // Мілісекунди в рядок «хв:сс.ммм»: 83456 → «1:23.456»
    public static function formatLap(int $ms): string
    {
        return sprintf('%d:%02d.%03d', intdiv($ms, 60000), intdiv($ms % 60000, 1000), $ms % 1000);
    }

    // Рядок «хв:сс.ммм» у мілісекунди: «1:23.456» → 83456. Формат заздалегідь перевіряє Form Request.
    public static function lapToMs(string $lap): int
    {
        [$minutes, $rest] = explode(':', $lap);
        [$seconds, $millis] = explode('.', $rest);

        return (int) $minutes * 60000 + (int) $seconds * 1000 + (int) $millis;
    }
}
