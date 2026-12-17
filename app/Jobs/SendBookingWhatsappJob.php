<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\WhatsappService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendBookingWhatsappJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public int $bookingId,
        public string $eventType = 'confirmed'
    ) {}

    public function handle(WhatsappService $whatsapp): void
    {
        $booking = Booking::find($this->bookingId);
        if ($booking) {
            $whatsapp->sendBookingUpdate($booking, $this->eventType);
        }
    }
}
