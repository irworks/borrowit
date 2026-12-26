<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Opening hours, which apply within a date range (e.g. lecture period or semester break).
 * Outside of all periods the standard opening hours apply.
 */
class OpeningHourPeriod extends Model
{
    protected $fillable = ['name', 'starts_on', 'ends_on', 'hours'];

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
        'hours' => 'array',
    ];

    public function covers(CarbonInterface $date): bool
    {
        $day = $date->format('Y-m-d');
        return $this->starts_on->format('Y-m-d') <= $day && $this->ends_on->format('Y-m-d') >= $day;
    }

    public function lengthInDays(): int
    {
        return (int) $this->starts_on->diffInDays($this->ends_on);
    }

    public function isPast(): bool
    {
        return $this->ends_on->endOfDay()->isPast();
    }

    public function isActive(): bool
    {
        return $this->covers(now());
    }

    public function scopeNotEndedBefore(Builder $query, CarbonInterface $date): void
    {
        $query->whereDate('ends_on', '>=', $date->format('Y-m-d'));
    }
}
