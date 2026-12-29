<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class BusinessHour extends Model
{
    use BelongsToStore;

    /** By weekday number. */
    public const WEEKDAYS = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];

    protected $fillable = ['store_id', 'weekday', 'opens_at', 'closes_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }

    /** weekday: 0 = Sunday ... 6 = Saturday (same as Carbon::dayOfWeek). closes_at <= opens_at means after midnight. */
    public function coversInstant(CarbonInterface $now): bool
    {
        $time = $now->format('H:i:s');
        $opens = substr($this->opens_at, 0, 8);
        $closes = substr($this->closes_at, 0, 8);
        $today = $now->dayOfWeek;

        if ($closes > $opens) {
            return $this->weekday === $today && $time >= $opens && $time < $closes;
        }

        // Shift that ends after midnight: the early-morning part belongs to the previous weekday.
        return ($this->weekday === $today && $time >= $opens)
            || ($this->weekday === ($today + 6) % 7 && $time < $closes);
    }
}
