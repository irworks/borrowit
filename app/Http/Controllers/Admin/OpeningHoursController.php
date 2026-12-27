<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClosedDayRequest;
use App\Http\Requests\OpeningHourPeriodRequest;
use App\Http\Requests\OpeningHoursRequest;
use App\Models\ClosedDay;
use App\Models\OpeningHourPeriod;
use App\Models\RegisterDomain;
use App\Services\OpeningHoursService;

/**
 * Admin UI for the opening hours: standard weekly hours, periods with their own
 * weekly hours (e.g. lecture period / semester break) and closed days (e.g. holidays).
 */
class OpeningHoursController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web', 'verified']);
    }

    private function authorizeAdmin(): void
    {
        $this->authorize('viewAny', RegisterDomain::class);
    }

    public function index(OpeningHoursService $openingHoursService)
    {
        $this->authorizeAdmin();
        $showPast = request()->boolean('past');
        $today = now()->startOfDay();

        return view('opening-hours.index', [
            'standardHours' => $openingHoursService->hours(),
            'periods' => OpeningHourPeriod::query()
                ->when(!$showPast, fn ($query) => $query->notEndedBefore($today))
                ->orderBy('starts_on')
                ->get(),
            'closedDays' => ClosedDay::query()
                ->when(!$showPast, fn ($query) => $query->whereDate('ends_on', '>=', $today->format('Y-m-d')))
                ->orderBy('starts_on')
                ->get(),
            'showPast' => $showPast,
            'preview' => $openingHoursService->calendar($today, 42),
            'configured' => $openingHoursService->isConfigured(),
        ]);
    }

    public function storeStandard(OpeningHoursRequest $request, OpeningHoursService $openingHoursService)
    {
        $this->authorizeAdmin();

        $openingHoursService->save($request->validated()['hours'] ?? []);

        return redirect(route('admin.opening-hours') . '#standard')->with('success', [__('settings.opening-hours-saved')]);
    }

    public function createPeriod()
    {
        $this->authorizeAdmin();

        // optionally start from an existing period (e.g. last year's lecture period)
        $template = request('copy') ? OpeningHourPeriod::find(request('copy')) : null;

        $period = new OpeningHourPeriod([
            'name' => $template?->name,
            'hours' => $template?->hours ?? [],
        ]);

        if ($template) {
            // suggest the same period one year later
            $period->starts_on = $template->starts_on->copy()->addYear();
            $period->ends_on = $template->ends_on->copy()->addYear();
        }

        return view('opening-hours.period', ['period' => $period, 'template' => $template]);
    }

    public function storePeriod(OpeningHourPeriodRequest $request)
    {
        $this->authorizeAdmin();

        OpeningHourPeriod::create($this->periodData($request));

        return redirect(route('admin.opening-hours') . '#periods')->with('success', [__('settings.period-saved')]);
    }

    public function editPeriod(OpeningHourPeriod $period)
    {
        $this->authorizeAdmin();

        return view('opening-hours.period', ['period' => $period, 'template' => null]);
    }

    public function updatePeriod(OpeningHourPeriodRequest $request, OpeningHourPeriod $period)
    {
        $this->authorizeAdmin();

        $period->update($this->periodData($request));

        return redirect(route('admin.opening-hours') . '#periods')->with('success', [__('settings.period-saved')]);
    }

    public function destroyPeriod(OpeningHourPeriod $period)
    {
        $this->authorizeAdmin();

        $period->delete();

        return redirect(route('admin.opening-hours') . '#periods')->with('success', [__('settings.period-deleted')]);
    }

    public function storeClosedDay(ClosedDayRequest $request)
    {
        $this->authorizeAdmin();
        $data = $request->validated();

        ClosedDay::updateOrCreate([
            'starts_on' => $data['starts_on']
        ],[
            'ends_on' => $data['ends_on'] ?? $data['starts_on'],
            'reason' => $data['reason'] ?? null,
        ]);

        return redirect(route('admin.opening-hours') . '#closed-days')->with('success', [__('settings.closed-day-saved')]);
    }

    public function destroyClosedDay(ClosedDay $closedDay)
    {
        $this->authorizeAdmin();

        $closedDay->delete();

        return redirect(route('admin.opening-hours') . '#closed-days')->with('success', [__('settings.closed-day-deleted')]);
    }

    private function periodData(OpeningHourPeriodRequest $request): array
    {
        $data = $request->validated();

        return [
            'name' => $data['name'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'hours' => OpeningHoursService::normalizeWeek($data['hours'] ?? []),
        ];
    }
}
