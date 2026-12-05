<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingService as BookingServiceItem;
use App\Models\BookingStatusHistory;
use App\Models\CouponUsage;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Salon;
use App\Models\SalonQrCode;
use App\Models\SalonQrScan;
use App\Models\User;
use App\Models\Worker;
use App\Notifications\BookingCompletedReviewRequestNotification;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingStatusChangedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        protected AvailabilityService $availability,
        protected PricingService $pricing,
        protected SlotReservationService $reservations,
        protected CommissionService $commissions,
    ) {}

    public function createBooking(
        User $customer,
        Salon $salon,
        array $data,
        ?string $sessionToken = null,
        ?array $qrAttribution = null
    ): Booking {
        return DB::transaction(function () use ($customer, $salon, $data, $sessionToken, $qrAttribution) {
            $date = $data['booking_date'];
            $time = $data['start_time'];
            $serviceIds = array_map('intval', $data['service_ids']);
            $requestedWorkerId = ! empty($data['worker_id']) ? (int) $data['worker_id'] : null;
            $paymentMethod = $data['payment_method'] ?? 'pay_at_salon';

            // Lock existing bookings for this salon + date to prevent concurrent double booking
            Booking::where('salon_id', $salon->id)
                ->whereDate('booking_date', $date)
                ->lockForUpdate()
                ->get();

            $slots = $this->availability->getAvailableSlots(
                $salon,
                $date,
                $serviceIds,
                $requestedWorkerId,
                $sessionToken
            );

            $matchingSlot = collect($slots)->firstWhere('time', $time);
            if (! $matchingSlot || empty($matchingSlot['available_worker_ids'])) {
                throw ValidationException::withMessages([
                    'start_time' => ['Selected time slot is no longer available. Please choose another slot.'],
                ]);
            }

            $assignedWorkerId = $requestedWorkerId ?: $matchingSlot['available_worker_ids'][0];
            $worker = Worker::where('salon_id', $salon->id)->findOrFail($assignedWorkerId);

            $pricing = $this->pricing->calculate(
                $salon,
                $serviceIds,
                $data['coupon_code'] ?? null,
                $customer->id,
                $paymentMethod
            );

            $startAt = Carbon::parse($date . ' ' . $time);
            $endAt = $startAt->copy()->addMinutes($pricing['total_duration_minutes']);

            $bookingSource = 'website';
            $qrCodeId = null;
            if ($qrAttribution && ! empty($qrAttribution['qr_code_id']) && ($qrAttribution['salon_id'] ?? null) == $salon->id) {
                $qr = SalonQrCode::where('id', $qrAttribution['qr_code_id'])->where('is_active', true)->first();
                if ($qr) {
                    $bookingSource = 'qr';
                    $qrCodeId = $qr->id;
                }
            }

            $paidAmount = in_array($paymentMethod, ['razorpay_full', 'razorpay_advance'], true)
                ? $pricing['payable_now_inr']
                : 0;

            $paymentStatus = match ($paymentMethod) {
                'razorpay_full' => 'paid',
                'razorpay_advance' => 'partially_paid',
                default => 'pending',
            };

            $booking = Booking::create([
                'booking_code' => 'SHB-' . date('Y') . '-' . strtoupper(Str::random(6)),
                'salon_id' => $salon->id,
                'customer_id' => $customer->id,
                'worker_id' => $worker->id,
                'booking_date' => $startAt->toDateString(),
                'start_at' => $startAt,
                'end_at' => $endAt,
                'total_duration_minutes' => $pricing['total_duration_minutes'],
                'subtotal_inr' => $pricing['subtotal_inr'],
                'discount_inr' => $pricing['discount_inr'],
                'tax_inr' => $pricing['tax_inr'],
                'total_amount_inr' => $pricing['total_amount_inr'],
                'paid_amount_inr' => $paidAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'status' => 'confirmed',
                'booking_source' => $bookingSource,
                'qr_code_id' => $qrCodeId,
                'coupon_id' => $pricing['coupon']?->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $cursor = $startAt->copy();
            foreach ($pricing['services'] as $service) {
                $svcEnd = $cursor->copy()->addMinutes($service->duration_minutes);
                BookingServiceItem::create([
                    'booking_id' => $booking->id,
                    'salon_service_id' => $service->id,
                    'worker_id' => $worker->id,
                    'service_name_en' => $service->name_en,
                    'service_name_hi' => $service->name_hi,
                    'price_inr' => $service->effectivePrice(),
                    'duration_minutes' => $service->duration_minutes,
                    'start_at' => $cursor,
                    'end_at' => $svcEnd,
                ]);
                $cursor = $svcEnd->copy()->addMinutes($service->buffer_minutes);
            }

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'changed_by' => $customer->id,
                'from_status' => null,
                'to_status' => 'confirmed',
                'note' => 'Booking created via ' . $bookingSource,
            ]);

            if ($paidAmount > 0) {
                Payment::create([
                    'booking_id' => $booking->id,
                    'gateway' => 'razorpay',
                    'gateway_order_id' => $data['razorpay_order_id'] ?? ('order_' . Str::random(10)),
                    'gateway_payment_id' => $data['razorpay_payment_id'] ?? ('pay_' . Str::random(10)),
                    'gateway_signature' => $data['razorpay_signature'] ?? null,
                    'amount_inr' => $paidAmount,
                    'status' => 'paid',
                ]);
            }

            if ($pricing['coupon']) {
                $pricing['coupon']->increment('used_count');
                CouponUsage::create([
                    'coupon_id' => $pricing['coupon']->id,
                    'user_id' => $customer->id,
                    'booking_id' => $booking->id,
                    'discount_inr' => $pricing['discount_inr'],
                ]);
            }

            if ($qrCodeId && ! empty($qrAttribution['scan_id'])) {
                SalonQrScan::where('id', $qrAttribution['scan_id'])
                    ->whereNull('converted_booking_id')
                    ->update(['converted_booking_id' => $booking->id]);
            }

            $salon->increment('total_bookings');

            if ($sessionToken) {
                $this->reservations->releaseForSession($sessionToken);
            }

            $booking->load(['salon.owner', 'worker', 'services', 'customer']);
            $customer->notify(new BookingConfirmedNotification($booking));
            $booking->salon->owner?->notify(new BookingConfirmedNotification($booking));

            return $booking;
        });
    }

    public function cancelBooking(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages(['status' => ['This booking cannot be cancelled.']]);
        }

        $oldStatus = $booking->status;
        $booking->update([
            'status' => 'cancelled',
            'cancelled_reason' => $reason,
        ]);

        if ($booking->paid_amount_inr > 0) {
            $payment = $booking->payments()->where('status', 'paid')->first();
            if ($payment) {
                Refund::create([
                    'payment_id' => $payment->id,
                    'booking_id' => $booking->id,
                    'amount_inr' => $booking->paid_amount_inr,
                    'reason' => $reason ?: 'Booking cancelled',
                    'status' => 'processed',
                    'gateway_refund_id' => 'rfnd_' . Str::random(10),
                ]);
                $booking->update(['payment_status' => 'refunded']);
            }
        }

        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'changed_by' => $actor->id,
            'from_status' => $oldStatus,
            'to_status' => 'cancelled',
            'note' => $reason ?: 'Cancelled by user',
        ]);

        $booking->loadMissing(['salon.owner', 'customer']);
        $booking->customer?->notify(new BookingStatusChangedNotification($booking, 'cancelled'));
        $booking->salon?->owner?->notify(new BookingStatusChangedNotification($booking, 'cancelled'));

        return $booking->fresh();
    }

    public function rescheduleBooking(Booking $booking, string $newDate, string $newTime, User $actor): Booking
    {
        if (in_array($booking->status, ['completed', 'cancelled', 'rejected'], true)) {
            throw ValidationException::withMessages(['status' => ['This booking cannot be rescheduled.']]);
        }

        return DB::transaction(function () use ($booking, $newDate, $newTime, $actor) {
            $serviceIds = $booking->services()->pluck('salon_service_id')->all();

            Booking::where('salon_id', $booking->salon_id)
                ->whereDate('booking_date', $newDate)
                ->lockForUpdate()
                ->get();

            $slots = $this->availability->getAvailableSlots(
                $booking->salon,
                $newDate,
                $serviceIds,
                $booking->worker_id,
                null,
                $booking->id
            );

            $matching = collect($slots)->firstWhere('time', $newTime);
            if (! $matching) {
                throw ValidationException::withMessages(['start_time' => ['Selected reschedule slot is not available.']]);
            }

            $startAt = Carbon::parse($newDate . ' ' . $newTime);
            $endAt = $startAt->copy()->addMinutes($booking->total_duration_minutes);

            $booking->update([
                'booking_date' => $startAt->toDateString(),
                'start_at' => $startAt,
                'end_at' => $endAt,
            ]);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'changed_by' => $actor->id,
                'from_status' => $booking->status,
                'to_status' => $booking->status,
                'note' => "Rescheduled to {$newDate} {$newTime}",
            ]);

            return $booking->fresh(['salon', 'worker', 'services']);
        });
    }

    public function transitionStatus(Booking $booking, string $toStatus, User $actor, ?string $note = null): Booking
    {
        $from = $booking->status;
        $booking->update(['status' => $toStatus]);

        if ($toStatus === 'completed') {
            if ($booking->payment_status !== 'paid') {
                $booking->update([
                    'payment_status' => 'paid',
                    'paid_amount_inr' => $booking->total_amount_inr,
                ]);
            }
            $this->commissions->recordEarning($booking);
        }

        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'changed_by' => $actor->id,
            'from_status' => $from,
            'to_status' => $toStatus,
            'note' => $note,
        ]);

        $booking->loadMissing(['salon', 'customer']);
        if ($toStatus === 'completed') {
            $booking->customer?->notify(new BookingCompletedReviewRequestNotification($booking));
        } else {
            $booking->customer?->notify(new BookingStatusChangedNotification($booking, $toStatus));
        }

        return $booking->fresh();
    }
}
