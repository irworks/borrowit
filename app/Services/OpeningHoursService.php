<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Opening hours of the lending office. They are stored per ISO weekday
 * (1 = Monday ... 7 = Sunday) with an opening and closing time (H:i).
 * A weekday without times is closed. If no weekday has opening hours,
 * no restrictions are applied at all.
 */
class OpeningHoursService
{
    public const SETTING_KEY = 'opening_hours';

    /**
     * @return array<int, array{open: ?string, close: ?string}>
     */
    public function hours(): array
    {
        $stored = Setting::get(self::SETTING_KEY, []);
        $hours = [];

        for ($day = 1; $day <= 7; $day++) {
            $open = $stored[$day]['open'] ?? $stored[(string)$day]['open'] ?? null;
            $close = $stored[$day]['close'] ?? $stored[(string)$day]['close'] ?? null;

            $hours[$day] = (!empty($open) && !empty($close) && $open < $close)
                ? ['open' => $open, 'close' => $close]
                : ['open' => null, 'close' => null];
        }

        return $hours;
    }

    /**
     * @param array<int, array{open: ?string, close: ?string}> $hours
     */
    public function save(array $hours): void
    {
        $data = [];
        for ($day = 1; $day <= 7; $day++) {
            $data[$day] = [
                'open' => $hours[$day]['open'] ?? null,
                'close' => $hours[$day]['close'] ?? null,
            ];
        }

        Setting::set(self::SETTING_KEY, $data);
    }

    public function isConfigured(): bool
    {
        foreach ($this->hours() as $day) {
            if ($day['open'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the office is open at the given point in time.
     * Always true, if no opening hours are configured.
     */
    public function isOpenAt(CarbonInterface $dateTime): bool
    {
        if (!$this->isConfigured()) {
            return true;
        }

        $day = $this->hours()[$dateTime->isoWeekday()];
        if ($day['open'] === null) {
            return false;
        }

        $time = $dateTime->format('H:i');
        return $time >= $day['open'] && $time <= $day['close'];
    }

    /**
     * The next point in time (at or after the given one), at which the office opens.
     */
    public function nextOpening(CarbonInterface $dateTime): ?Carbon
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $hours = $this->hours();
        $date = Carbon::instance($dateTime)->startOfDay();

        for ($i = 0; $i <= 7; $i++) {
            $day = $hours[$date->isoWeekday()];
            if ($day['open'] !== null) {
                $opening = $date->copy()->setTimeFromTimeString($day['open']);
                if ($opening->greaterThanOrEqualTo($dateTime)) {
                    return $opening;
                }
            }

            $date->addDay();
        }

        return null;
    }

    /**
     * Returns the given return date, if the office is open at that time.
     * Otherwise the next opening time (e.g. the next morning) is returned.
     */
    public function adjustReturn(CarbonInterface $to): Carbon
    {
        if ($this->isOpenAt($to)) {
            return Carbon::instance($to);
        }

        return $this->nextOpening($to) ?? Carbon::instance($to);
    }

    /**
     * Human-readable list of opening hours, e.g. ["Mo: 10:00 - 14:00", ...].
     * Closed days are omitted.
     * @return string[]
     */
    public function formatted(): array
    {
        $lines = [];
        foreach ($this->hours() as $day => $hours) {
            if ($hours['open'] === null) {
                continue;
            }

            $lines[] = __('settings.weekday-short-' . $day) . ': ' . $hours['open'] . ' - ' . $hours['close'];
        }

        return $lines;
    }

    public function formattedString(): string
    {
        return implode(', ', $this->formatted());
    }
}
