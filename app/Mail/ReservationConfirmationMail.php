<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Services\OpeningHoursService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the user after a reservation has been submitted.
 */
class ReservationConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.reservation-confirmation-subject', ['id' => $this->reservation->id, 'app' => config('app.name')]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.reservations.confirmation',
            with: [
                'reservation' => $this->reservation,
                'openingHours' => app(OpeningHoursService::class)->formatted($this->reservation->from),
            ],
        );
    }
}
