<?php

namespace App\Http\Controllers;

use App\Models\Booking;

/**
 * Shows a payment information preview for a completed customer booking.
 * No payment provider, payment attempt, or payment status is created here.
 */
class PaymentDemoController extends Controller
{
    public function show(Booking $booking)
    {
        abort_unless((int) $booking->customer_id === (int) auth()->id(), 404);
        abort_unless($booking->status === 'completed' && $booking->completed_at, 404);
        $booking->load(['service', 'provider']);

        return view('bookings.payment-demo', compact('booking'));
    }
}
