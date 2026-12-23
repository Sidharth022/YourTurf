<?php

namespace Tests\Feature;

use App\Mail\BookingLifecycleMail;
use App\Models\PaymentGatewaySetting;
use App\Models\Turf;
use App\Models\User;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RazorpayAutoRenewalAndMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        PaymentGatewaySetting::where('provider', 'razorpay')->firstOrFail()->update([
            'key_id' => 'rzp_test_U8FUzygf9YLjfK',
            'key_secret' => 'whZZ4gBvsnQ5dw9BZq0pfPTt',
            'webhook_secret' => 'whsec_test_turfsaas_12345',
            'mode' => 'test',
            'is_active' => true,
        ]);
    }

    public function test_booking_confirmation_and_cancellation_emails_are_dispatched(): void
    {
        Mail::fake();

        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();

        // Booking confirmation + cancellation emails
        $turf = Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
        $turf->update(['on_arrival_min_percent' => 0, 'offline_payment_enabled' => true]);

        $bookingService = app(BookingService::class);
        $date = Carbon::parse('next tuesday')->startOfDay();
        $slotKey = $date->copy()->setTime(11, 0)->format('Y-m-d H:i');

        $booking = $bookingService->createHoldBooking($turf, $customer, [
            'booking_date' => $date->toDateString(),
            'slot_keys' => [$slotKey],
            'player_count' => 8,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_BookMailTest01',
                'entity' => 'order',
                'amount' => (int) round((float) $booking->total_amount * 100),
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_BookMailTest01' => Http::response([
                'id' => 'pay_BookMailTest01',
                'order_id' => 'order_BookMailTest01',
                'status' => 'captured',
                'method' => 'upi',
            ], 200),
        ]);

        $bookingService->prepareRazorpayBookingOrder($booking, 'online_full', 'razorpay_upi');
        $bookSig = hash_hmac('sha256', 'order_BookMailTest01|pay_BookMailTest01', 'whZZ4gBvsnQ5dw9BZq0pfPTt');

        $finalized = $bookingService->finalizeBookingPayment(
            $booking,
            'online_full',
            'razorpay_upi',
            'order_BookMailTest01',
            'pay_BookMailTest01',
            $bookSig
        );
        Mail::assertSent(BookingLifecycleMail::class, function (BookingLifecycleMail $mail) use ($customer, $finalized) {
            return $mail->eventType === 'confirmed'
                && (int) $mail->booking->id === (int) $finalized->id
                && $mail->hasTo($customer->email);
        });

        $bookingService->cancelBooking($finalized, 'Rain delay');
        Mail::assertSent(BookingLifecycleMail::class, function (BookingLifecycleMail $mail) use ($customer, $finalized) {
            return $mail->eventType === 'cancelled'
                && (int) $mail->booking->id === (int) $finalized->id
                && $mail->hasTo($customer->email);
        });
    }
}
