<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\VendorEarning;

class CommissionService
{
    public function recordEarning(Booking $booking): VendorEarning
    {
        $existing = VendorEarning::where('booking_id', $booking->id)->first();
        if ($existing) {
            return $existing;
        }

        $rate = (float) ($booking->salon->commission_rate_pct ?? Setting::getValue('global_commission_pct', 10.00));
        $gross = $booking->total_amount_inr;
        $commission = (int) round($gross * ($rate / 100));
        $net = max(0, $gross - $commission);

        return VendorEarning::create([
            'salon_id' => $booking->salon_id,
            'booking_id' => $booking->id,
            'gross_amount_inr' => $gross,
            'commission_rate_pct' => $rate,
            'commission_amount_inr' => $commission,
            'net_earning_inr' => $net,
            'status' => 'available',
        ]);
    }
}
