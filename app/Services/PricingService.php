<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Setting;
use Illuminate\Validation\ValidationException;

class PricingService
{
    /**
     * Server-side authoritative pricing calculation.
     */
    public function calculate(
        Salon $salon,
        array $serviceIds,
        ?string $couponCode = null,
        ?int $customerId = null,
        string $paymentMethod = 'pay_at_salon'
    ): array {
        $services = SalonService::where('salon_id', $salon->id)
            ->whereIn('id', $serviceIds)
            ->where('is_active', true)
            ->get();

        if ($services->isEmpty() || $services->count() !== count(array_unique($serviceIds))) {
            throw ValidationException::withMessages([
                'service_ids' => ['One or more selected services are unavailable at this salon.'],
            ]);
        }

        $subtotal = (int) $services->sum(fn (SalonService $s) => $s->effectivePrice());
        $totalDuration = (int) $services->sum(fn (SalonService $s) => $s->duration_minutes + $s->buffer_minutes);

        $discount = 0;
        $coupon = null;

        if ($couponCode) {
            $coupon = $this->validateCoupon($couponCode, $salon->id, $subtotal, $customerId);
            if ($coupon->discount_type === 'percentage') {
                $discount = (int) round($subtotal * ($coupon->discount_value / 100));
                if ($coupon->max_discount_inr) {
                    $discount = min($discount, $coupon->max_discount_inr);
                }
            } else {
                $discount = min($subtotal, (int) $coupon->discount_value);
            }
        }

        $taxable = max(0, $subtotal - $discount);
        $gstPct = (float) Setting::getValue('gst_tax_pct', 18);
        $tax = (int) round($taxable * ($gstPct / 100));
        $total = $taxable + $tax;

        $advancePct = (int) ($salon->advance_payment_pct ?: 20);
        $payableNow = match ($paymentMethod) {
            'razorpay_full' => $total,
            'razorpay_advance' => (int) max(1, round($total * ($advancePct / 100))),
            default => 0,
        };

        return [
            'services' => $services,
            'total_duration_minutes' => $totalDuration,
            'subtotal_inr' => $subtotal,
            'discount_inr' => $discount,
            'tax_inr' => $tax,
            'total_amount_inr' => $total,
            'payable_now_inr' => $payableNow,
            'coupon' => $coupon,
        ];
    }

    public function validateCoupon(string $code, int $salonId, int $subtotal, ?int $customerId = null): Coupon
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->first();

        if (! $coupon) {
            throw ValidationException::withMessages(['coupon_code' => ['Invalid or inactive coupon code.']]);
        }
        if ($coupon->salon_id && $coupon->salon_id !== $salonId) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon is not valid for this salon.']]);
        }
        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon is not active yet.']]);
        }
        if ($coupon->expires_at && now()->gt($coupon->expires_at)) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon has expired.']]);
        }
        if ($subtotal < $coupon->min_order_inr) {
            throw ValidationException::withMessages([
                'coupon_code' => ["Minimum order of ₹{$coupon->min_order_inr} required for this coupon."],
            ]);
        }
        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['coupon_code' => ['Coupon usage limit reached.']]);
        }
        if ($customerId && $coupon->per_customer_limit) {
            $usedByCustomer = CouponUsage::where('coupon_id', $coupon->id)
                ->where('user_id', $customerId)
                ->count();
            if ($usedByCustomer >= $coupon->per_customer_limit) {
                throw ValidationException::withMessages(['coupon_code' => ['You have already used this coupon.']]);
            }
        }

        return $coupon;
    }
}
