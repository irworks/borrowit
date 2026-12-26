<?php

namespace App\Services;

use App\Mail\ReservationConfirmationMail;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends e-mails related to reservations. Failures are logged, but never
 * prevent the reservation itself from being submitted.
 */
class ReservationNotificationService
{
    public function reservationSubmitted(Reservation $reservation): void
    {
        $this->sendConfirmation($reservation);
    }

    public function sendConfirmation(Reservation $reservation): void
    {
        try {
            Mail::to($reservation->user)->send(new ReservationConfirmationMail($reservation));
        } catch (\Throwable $e) {
            Log::error('Could not send reservation confirmation mail', ['reservation' => $reservation->id, 'exception' => $e]);
        }
    }
}
