<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the customer when a booking's status changes to one of the
 * customer-facing states (confirmed / completed / cancelled).
 */
class BookingStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $status,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: app(EmailTemplateService::class)->statusSubject($this->booking, $this->status),
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: app(EmailTemplateService::class)->renderStatus($this->booking, $this->status),
        );
    }
}
