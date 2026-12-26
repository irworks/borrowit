<?php

namespace App\Services;

use App\Models\ClosedDay;
use App\Models\OpeningHourPeriod;
use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Opening hours of the lending office.
 *
 * Which opening hours apply on a given date is determined as follows:
 * 1. On a closed day (e.g. holidays), the office is closed.
 * 2. If the date lies within an opening hour period (e.g. lecture period), the
 *    weekly hours of that period apply. If several periods overlap, the shortest one wins.
 * 3. Otherwise the standard weekly opening hours apply.
 *
 * Weekly hours are stored per ISO weekday (1 = Monday ... 7 = Sunday) with an opening
 * and closing time (H:i). A weekday without times is closed. If neither the standard
 * hours nor any period contain opening hours, no time restrictions are applied
 * (closed days still apply).
 */
class OpeningHoursService
{
    public const SETTING_KEY = 'opening_hours';

    /** How many days ahead the calendar for the reservation UI is generated. */
    public const CALENDAR_DAYS = 400;

    private ?Collection $periods = null;
    private ?Collection $closedDays = null;
    private ?bool $configured = null;

    /**
     * Bring weekly hours into a normalized form: every weekday with either valid times or nulls.
     * @return array<int, array{open: ?string, close: ?string}>
     */
    public static function normalizeWeek(?array $stored): array
    {
        $stored = $stored ?? [];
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

    public static function weekHasHours(array $week): bool
    {
        foreach (self::normalizeWeek($week) as $day) {
            if ($day['open'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Standard weekly opening hours, which apply outside of all periods.
     * @return array<int, array{open: ?string, close: ?string}>
     */
    public function hours(): array
    {
        return self::normalizeWeek(Setting::get(self::SETTING_KEY, []));
    }

    /**
     * Save the standard weekly opening hours.
     * @param array<int, array{open: ?string, close: ?string}> $hours
     */
    public function save(array $hours): void
    {
        Setting::set(self::SETTING_KEY, self::normalizeWeek($hours));
        $this->flush();
    }

    public function flush(): void
    {
        $this->periods = null;
        $this->closedDays = null;
        $this->configured = null;
    }

    /**
     * @return Collection<OpeningHourPeriod>
     */
    public function periods(): Collection
    {
        return $this->periods ??= OpeningHourPeriod::orderBy('starts_on')->get();
    }

    /**
     * @return Collection<ClosedDay>
     */
    public function closedDays(): Collection
    {
        return $this->closedDays ??= ClosedDay::orderBy('starts_on')->get();
    }

    /**
     * Whether any time restrictions apply (standard hours or any period with opening hours).
     */
    public function isConfigured(): bool
    {
        return $this->configured ??= self::weekHasHours($this->hours())
            || $this->periods()->contains(fn (OpeningHourPeriod $period) => self::weekHasHours($period->hours ?? []));
    }

    public function closedDayFor(CarbonInterface $date): ?ClosedDay
    {
        return $this->closedDays()->first(fn (ClosedDay $closedDay) => $closedDay->covers($date));
    }

    /**
     * The period, which applies on the given date. If several periods overlap, the shortest one wins.
     */
    public function periodFor(CarbonInterface $date): ?OpeningHourPeriod
    {
        return $this->periods()
            ->filter(fn (OpeningHourPeriod $period) => $period->covers($date))
            ->sortBy([
                fn (OpeningHourPeriod $a, OpeningHourPeriod $b) => $a->lengthInDays() <=> $b->lengthInDays(),
                fn (OpeningHourPeriod $a, OpeningHourPeriod $b) => $b->id <=> $a->id,
            ])
            ->first();
    }

    /**
     * Weekly hours, which apply in the week of the given date (period or standard hours).
     * @return array<int, array{open: ?string, close: ?string}>
     */
    public function weekFor(CarbonInterface $date): array
    {
        $period = $this->periodFor($date);
        return $period ? self::normalizeWeek($period->hours) : $this->hours();
    }

    /**
     * Opening hours on the given date or null, if closed.
     * Without any configured opening hours, every day (except closed days) is open all day.
     * @return array{open: string, close: string}|null
     */
    public function hoursForDate(CarbonInterface $date): ?array
    {
        if ($this->closedDayFor($date) !== null) {
            return null;
        }

        if (!$this->isConfigured()) {
            return ['open' => '00:00', 'close' => '23:59'];
        }

        $day = $this->weekFor($date)[$date->isoWeekday()];
        return $day['open'] === null ? null : $day;
    }

    /**
     * Whether the office is open at the given point in time.
     */
    public function isOpenAt(CarbonInterface $dateTime): bool
    {
        $hours = $this->hoursForDate($dateTime);
        if ($hours === null) {
            return false;
        }

        $time = $dateTime->format('H:i');
        return $time >= $hours['open'] && $time <= $hours['close'];
    }

    /**
     * The next point in time (at or after the given one), at which the office opens.
     */
    public function nextOpening(CarbonInterface $dateTime): ?Carbon
    {
        $date = Carbon::instance($dateTime)->startOfDay();

        for ($i = 0; $i <= self::CALENDAR_DAYS; $i++) {
            $hours = $this->hoursForDate($date);
            if ($hours !== null) {
                $opening = $date->copy()->setTimeFromTimeString($hours['open']);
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
     * Day by day overview, e.g. for the reservation UI and the admin preview.
     * @return array<string, array{open: ?string, close: ?string, closed: ?string, period: ?string}>
     */
    public function calendar(?CarbonInterface $from = null, int $days = self::CALENDAR_DAYS): array
    {
        $date = Carbon::instance($from ?? now())->startOfDay();
        $calendar = [];

        for ($i = 0; $i < $days; $i++) {
            $closedDay = $this->closedDayFor($date);
            $hours = $closedDay === null ? $this->hoursForDate($date) : null;

            $calendar[$date->format('Y-m-d')] = [
                'open' => $hours['open'] ?? null,
                'close' => $hours['close'] ?? null,
                'closed' => $closedDay ? ($closedDay->reason ?: __('settings.closed')) : null,
                'period' => $this->periodFor($date)?->name,
            ];

            $date->addDay();
        }

        return $calendar;
    }

    /**
     * Human-readable list of the weekly hours, which apply on the given date (default: today),
     * e.g. ["Mo: 10:00 - 14:00", ...]. Closed days are omitted.
     * @return string[]
     */
    public function formatted(?CarbonInterface $date = null): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        return self::formatWeek($this->weekFor($date ?? now()));
    }

    /**
     * @return string[]
     */
    public static function formatWeek(array $week): array
    {
        $lines = [];
        foreach (self::normalizeWeek($week) as $day => $hours) {
            if ($hours['open'] === null) {
                continue;
            }

            $lines[] = __('settings.weekday-short-' . $day) . ': ' . $hours['open'] . ' - ' . $hours['close'];
        }

        return $lines;
    }

    public function formattedString(?CarbonInterface $date = null): string
    {
        return implode(', ', $this->formatted($date));
    }

    /**
     * Information about the opening hours for users: the hours currently in effect,
     * upcoming changes of the opening hours and upcoming closed days.
     * @return array{current: array{name: ?string, until: ?string, lines: string[]}, upcoming: array, closed: string[]}
     */
    public function overview(int $daysAhead = 90): array
    {
        $today = now()->startOfDay();
        $currentPeriod = $this->periodFor($today);

        $upcoming = $this->periods()
            ->filter(fn (OpeningHourPeriod $period) => $period->starts_on->greaterThan($today)
                && $period->starts_on->lessThanOrEqualTo($today->copy()->addDays($daysAhead)))
            ->map(fn (OpeningHourPeriod $period) => [
                'name' => $period->name,
                'from' => $period->starts_on->format('d.m.Y'),
                'until' => $period->ends_on->format('d.m.Y'),
                'lines' => self::formatWeek($period->hours),
            ])
            ->values()
            ->all();

        $closed = $this->closedDays()
            ->filter(fn (ClosedDay $closedDay) => $closedDay->ends_on->greaterThanOrEqualTo($today)
                && $closedDay->starts_on->lessThanOrEqualTo($today->copy()->addDays($daysAhead)))
            ->map(fn (ClosedDay $closedDay) => $closedDay->label())
            ->values()
            ->all();

        return [
            'current' => [
                'name' => $currentPeriod?->name,
                'until' => $currentPeriod?->ends_on->format('d.m.Y'),
                'lines' => $this->formatted($today),
            ],
            'upcoming' => $upcoming,
            'closed' => $closed,
        ];
    }
}
