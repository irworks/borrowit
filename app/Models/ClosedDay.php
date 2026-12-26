<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * A single day or a range of days on which the lending office is closed (e.g. holidays).
 */
class ClosedDay extends Model
{
    protected $fillable = ['starts_on', 'ends_on', 'reason'];

    protected static function booted(): void
    {
        // the opening hours service caches periods and closed days per request
        $flush = fn () => app(\App\Services\OpeningHoursService::class)->flush();
        static::saved($flush);
        static::deleted($flush);
    }

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    public function covers(CarbonInterface $date): bool
    {
        $day = $date->format('Y-m-d');
        return $this->starts_on->format('Y-m-d') <= $day && $this->ends_on->format('Y-m-d') >= $day;
    }

    public function isPast(): bool
    {
        return $this->ends_on->endOfDay()->isPast();
    }

    public function isSingleDay(): bool
    {
        return $this->starts_on->isSameDay($this->ends_on);
    }

    public function label(): string
    {
        $format = 'd.m.Y';
        $range = $this->isSingleDay()
            ? $this->starts_on->format($format)
            : $this->starts_on->format($format) . ' - ' . $this->ends_on->format($format);

        return $this->reason ? "$range ({$this->reason})" : $range;
    }
}
