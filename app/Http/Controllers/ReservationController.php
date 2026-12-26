<?php

namespace App\Http\Controllers;

use App\Http\Controllers\User\AuthUserController;
use App\Http\Requests\ReserveItemRequest;
use App\Http\Requests\UpdateReservationItemRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\ItemStack;
use App\Models\Reservation;
use App\Models\ReservationItemStack;
use App\Services\OpeningHoursService;
use App\Services\OrganisationService;
use App\Services\ReservationNotificationService;
use App\Models\Organisation;
use App\Http\Requests\UpdateReservationOrganisationRequest;
use App\Services\ReservationService;
use Carbon\Carbon;

class ReservationController extends AuthUserController
{
    private ReservationService $reservationService;
    public function __construct(ReservationService $reservationService)
    {
        parent::__construct();

        $this->reservationService = $reservationService;
    }

    /**
     * Show the current reservation
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Foundation\Application
     */
    public function edit()
    {
        $reservation = $this->reservationService->currentReservationForUser($this->user());
        $items = $this->reservationService->checkAvailability($reservation);

        return view('user.reservation.edit', [
            'reservation' => $reservation,
            'items' => $items,
            'openingHours' => app(OpeningHoursService::class)->overview(),
            'reservationConfig' => [
                'configured' => app(OpeningHoursService::class)->isConfigured(),
                'days' => app(OpeningHoursService::class)->calendar(),
                'weekdays' => collect(range(1, 7))->mapWithKeys(fn ($day) => [$day => __('settings.weekday-short-' . $day)]),
                'slotMinutes' => 15,
                'messages' => [
                    'toClosed' => __('reservation.to-closed-day'),
                    'closed' => __('settings.closed'),
                ],
            ],
            'organisations' => app(OrganisationService::class)->selectArrayWithLockState(true),
        ]);
    }

    /**
     * Checks the availability for the current reservation.
     * Reservation and items are loaded from the database (the current not submitted
     * reservation, which belongs to the current user)
     * @return \Illuminate\Http\JsonResponse
     */
    public function availability()
    {
        $reservation = $this->reservationService->currentReservationForUser($this->user());
        $items = $this->reservationService->checkAvailability($reservation);

        return response()->json([
            'data' => $items,
            'reservation' => [
                'from' => $reservation->from->format('Y-m-d\TH:i'),
                'to' => $reservation->to->format('Y-m-d\TH:i'),
                'organisation_id' => $reservation->organisation_id ?? 0,
                'organisation_locked' => app(OrganisationService::class)->isLocked($reservation->organisation_id),
            ]
        ]);
    }

    /**
     * Update the from and to datetimes for the current reservation.
     * The beginning has to be within the opening hours. If the end is outside
     * the opening hours, it is moved to the next opening time and a notice is returned.
     * @param UpdateReservationRequest $request
     * @param OpeningHoursService $openingHoursService
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateReservationRequest $request, OpeningHoursService $openingHoursService)
    {
        $data = $request->validated();
        $from = Carbon::createFromFormat('Y-m-d\TH:i', $data['from'])->startOfMinute();
        $to = Carbon::createFromFormat('Y-m-d\TH:i', $data['to'])->startOfMinute();

        if ($from->lessThan(Carbon::now()->startOfMinute())) {
            return response()->json([
                'message' => __('reservation.from-in-past'),
                'errors' => ['from' => [__('reservation.from-in-past')]],
            ], 422);
        }

        if ($closedDay = $openingHoursService->closedDayFor($from)) {
            $message = __('reservation.from-closed-day', ['day' => $closedDay->label()]);
            return response()->json(['message' => $message, 'errors' => ['from' => [$message]]], 422);
        }

        if (!$openingHoursService->isOpenAt($from)) {
            return response()->json([
                'message' => __('reservation.from-outside-opening-hours', ['hours' => $openingHoursService->formattedString($from)]),
                'errors' => ['from' => [__('reservation.from-outside-opening-hours', ['hours' => $openingHoursService->formattedString($from)])]],
            ], 422);
        }

        $notice = null;
        $adjustedTo = $openingHoursService->adjustReturn($to);
        if (!$adjustedTo->equalTo($to)) {
            $notice = __('reservation.to-adjusted', [
                'date' => $adjustedTo->format('d.m.Y H:i'),
                'hours' => $openingHoursService->formattedString($adjustedTo),
            ]);
        }

        $reservation = $this->reservationService->currentReservationForUser($this->user());
        $reservation->update([
            'from' => $from,
            'to' => $adjustedTo,
        ]);

        return response()->json([
            'from' => $from->format('Y-m-d\TH:i'),
            'to' => $adjustedTo->format('Y-m-d\TH:i'),
            'notice' => $notice,
        ]);
    }

    /**
     * Set the organisation, for which the current reservation is made.
     * @param UpdateReservationOrganisationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateOrganisation(UpdateReservationOrganisationRequest $request)
    {
        $organisationId = (int) ($request->validated()['organisation_id'] ?? 0);
        $reservation = $this->reservationService->currentReservationForUser($this->user());
        $reservation->update([
            'organisation_id' => $organisationId > 0 && Organisation::whereKey($organisationId)->exists() ? $organisationId : null,
        ]);

        return response()->json([
            'organisation_id' => $reservation->organisation_id,
            'locked' => app(OrganisationService::class)->isLocked($reservation->organisation_id),
            'message' => app(OrganisationService::class)->isLocked($reservation->organisation_id) ? __('reservation.organisation-locked') : null,
        ]);
    }

    public function updateItem(UpdateReservationItemRequest $request, ReservationItemStack $itemStack)
    {
        abort_if($itemStack->reservation->user_id !== $this->user()->id, 403);

        $data = $request->validated();

        if ($data['quantity'] <= 0) {
            $itemStack->delete();
        } elseif ($itemStack->itemStack->is_set) {
            // sets can only be reserved as a whole: decreasing removes the set
            if ($data['quantity'] < $itemStack->quantity) {
                $itemStack->delete();
            } else {
                $itemStack->update(['quantity' => $itemStack->itemStack->intactItems()->count()]);
            }
        } else {
            $itemStack->update(['quantity' => $data['quantity']]);
        }

        return true;
    }

    /**
     * @param ReserveItemRequest $request
     * Add an ItemStack in a given quantity to the current reservation.
     * If no reservation exists, a new one will be created.
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function add(ReserveItemRequest $request)
    {
        $data = $request->validated();
        $reservation = $this->reservationService->currentReservationForUser($this->user());
        $this->reservationService->addItemStack($reservation, $data['item_stack_id'], $data['quantity']);

        return redirect(route('reservation.edit'));
    }

    /**
     * Submit the current reservation.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function submit(UpdateReservationOrganisationRequest $request, OpeningHoursService $openingHoursService)
    {
        $reservation = $this->reservationService->currentReservationForUser($this->user());

        if ($request->has('organisation_id')) {
            $organisationId = (int) $request->validated()['organisation_id'];
            $reservation->update([
                'organisation_id' => $organisationId > 0 && Organisation::whereKey($organisationId)->exists() ? $organisationId : null,
            ]);
        }

        if (app(OrganisationService::class)->isLocked($reservation->organisation_id)) {
            return back()->withErrors([__('reservation.organisation-locked')]);
        }

        if ($reservation->organisation_id === null && $this->reservationService->requiresOrganisation($reservation)) {
            return back()->withErrors([__('reservation.organisation-required')]);
        }

        if (!$openingHoursService->isOpenAt($reservation->from) || !$openingHoursService->isOpenAt($reservation->to)) {
            return back()->withErrors([__('reservation.outside-opening-hours', ['hours' => $openingHoursService->formattedString($reservation->from)])]);
        }

        $success = $this->reservationService->submit($reservation);
        if ($success === false) {
            return back()->withErrors([__('reservation.failed')]);
        }

        app(ReservationNotificationService::class)->reservationSubmitted($reservation->fresh());

        return redirect(route('reservation.done'));
    }

    public function done()
    {
        return view('user.reservation.done');
    }

    public function cancel(Reservation $reservation)
    {
        abort_if($reservation->user_id !== auth()->user()->id || $reservation->isFulfilled(), 404);

        $reservation->reservationItemStacks()->delete();
        $reservation->delete();

        return back()->with('success', [__('reservation.retracted')]);
    }
}
