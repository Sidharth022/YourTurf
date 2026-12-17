<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingLifecycleMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $eventType = 'confirmed'
    ) {}

    public function envelope(): Envelope
    {
        $siteName = (string) setting('site_name', config('app.name', 'YourTurf'));
        $turfName = $this->booking->turf?->name ?? 'Sports Turf';
        $ref = $this->booking->booking_reference;

        $subject = match ($this->eventType) {
            'cancelled' => "Booking Cancelled ({$ref}) at {$turfName} | {$siteName}",
            'pending' => "Booking Reserved ({$ref}) at {$turfName} | {$siteName}",
            'match_reminder' => "Match Reminder: {$ref} at {$turfName} Today | {$siteName}",
            default => "Booking Confirmed ({$ref}) at {$turfName} | {$siteName}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-lifecycle',
        );
    }
}
