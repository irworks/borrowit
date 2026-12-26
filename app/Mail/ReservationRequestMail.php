<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the admins (and category specific addresses) when a new reservation has been submitted.
 */
class ReservationRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->reservation->user->email, $this->reservation->user->name)],
            subject: __('mail.reservation-request-subject', [
                'id' => $this->reservation->id,
                'name' => $this->reservation->user->name,
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.reservations.request',
            with: ['reservation' => $this->reservation],
        );
    }
}
