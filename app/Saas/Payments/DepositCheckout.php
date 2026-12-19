<?php

namespace App\Saas\Payments;

use App\Models\Reservation;
use Illuminate\Support\Str;

/**
 * Deposit checkout for online unit reservations, on top of the same
 * gateway-agnostic configuration as subscription billing. With the shipped
 * manual gateway there is no hosted checkout: the buyer gets a payment
 * reference + transfer instructions and staff confirm receipt in the ERP
 * (or a future provider webhook marks it paid). A real provider only needs
 * to return a hosted URL here.
 */
class DepositCheckout
{
    /** @return array{gateway:string, checkoutUrl:?string, reference:string, instructions:string} */
    public function start(Reservation $reservation): array
    {
        $reference = $reservation->payment_reference ?: 'DEP-'.strtoupper(Str::random(10));
        $reservation->forceFill(['payment_reference' => $reference])->save();
        $gateway = (string) config('saas.billing.gateway', 'manual');

        return [
            'gateway' => $gateway,
            'checkoutUrl' => null, // manual gateway: bank transfer / cash, confirmed by staff
            'reference' => $reference,
            'instructions' => tr(
                'حوّل مبلغ مقدم الحجز مع ذكر المرجع '.$reference.' وسيؤكد فريق المبيعات الاستلام',
                'Transfer the booking deposit quoting reference '.$reference.'; the sales team will confirm receipt'
            ),
        ];
    }

    public function markPaid(Reservation $reservation, string $method = 'transfer', ?string $reference = null): Reservation
    {
        $reservation->forceFill([
            'deposit_status' => 'paid', 'payment_method' => $method,
            'payment_reference' => $reference ?: $reservation->payment_reference,
            'deposit_paid_at' => now(),
            // A paid deposit extends the hold to the reservation expiry date.
            'hold_expires_at' => $reservation->expires_at
                ? $reservation->expires_at->copy()->endOfDay() : $reservation->hold_expires_at,
        ])->save();

        return $reservation;
    }
}
