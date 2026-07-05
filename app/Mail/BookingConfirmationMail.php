<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the customer confirming their booking request.
 */
class BookingConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Xác nhận đặt tour #{$this->booking->reference} — The Retro Paths",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.booking.confirmation',
            with: ['booking' => $this->booking],
        );
    }
}
