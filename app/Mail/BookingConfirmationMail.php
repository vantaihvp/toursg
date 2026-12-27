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
 * Sent to the customer confirming their booking request.
 */
class BookingConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: app(EmailTemplateService::class)->subject($this->booking, 'confirm_subject', EmailTemplateService::DEFAULT_SUBJECT),
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: app(EmailTemplateService::class)->renderConfirmation($this->booking),
        );
    }
}
