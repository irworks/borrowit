<?php

namespace App\Services;

use App\Mail\ReservationConfirmationMail;
use App\Mail\ReservationRequestMail;
use App\Models\Category;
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
        $this->sendRequestToAdmins($reservation);
    }

    /**
     * All addresses, which should be notified about a new reservation:
     * the global address(es) from the admin settings plus the override
     * address of every category, which has items in this reservation.
     * @return string[]
     */
    public function requestRecipients(Reservation $reservation): array
    {
        $recipients = app(SettingsService::class)->notificationEmails();

        $categoryEmails = Category::query()
            ->whereNotNull('notification_email')
            ->whereIn('id', $reservation->reservationItemStacks()
                ->join('item_stacks', 'reservation_item_stacks.item_stack_id', '=', 'item_stacks.id')
                ->select('item_stacks.category_id'))
            ->pluck('notification_email');

        foreach ($categoryEmails as $emails) {
            $recipients = array_merge($recipients, SettingsService::splitEmails($emails));
        }

        return array_values(array_unique(array_map('strtolower', $recipients)));
    }

    public function sendRequestToAdmins(Reservation $reservation): void
    {
        foreach ($this->requestRecipients($reservation) as $recipient) {
            try {
                Mail::to($recipient)->send(new ReservationRequestMail($reservation));
            } catch (\Throwable $e) {
                Log::error('Could not send reservation request mail', ['reservation' => $reservation->id, 'recipient' => $recipient, 'exception' => $e]);
            }
        }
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
