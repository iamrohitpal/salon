<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Salon;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\OtpService;
use App\Services\PricingService;
use App\Services\RazorpayService;
use App\Services\SlotReservationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function checkoutPage(Request $request, string $slug): Response
    {
        $salon = Salon::where('slug', $slug)
            ->where('status', 'active')
            ->with(['activeServices.category', 'activeWorkers', 'hours'])
            ->firstOrFail();

        $selectedServiceIds = collect(explode(',', (string) $request->query('services', '')))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (empty($selectedServiceIds) && $salon->activeServices->isNotEmpty()) {
            $selectedServiceIds = [$salon->activeServices->first()->id];
        }

        return Inertia::render('Marketplace/BookingCheckout', [
            'salon' => $salon,
            'initialServiceIds' => $selectedServiceIds,
            'initialWorkerId' => $request->query('worker') ? (int) $request->query('worker') : null,
        ]);
    }

    public function slots(Request $request, string $slug, AvailabilityService $availability): JsonResponse
    {
        $salon = Salon::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $data = $request->validate([
            'date' => ['required', 'date'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer'],
            'worker_id' => ['nullable', 'integer'],
        ]);

        $slots = $availability->getAvailableSlots(
            $salon,
            $data['date'],
            $data['service_ids'],
            $data['worker_id'] ?? null,
            $request->session()->getId()
        );

        return response()->json(['slots' => $slots]);
    }

    public function quote(Request $request, string $slug, PricingService $pricing): JsonResponse
    {
        $salon = Salon::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $data = $request->validate([
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer'],
            'coupon_code' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'in:razorpay_full,razorpay_advance,pay_at_salon'],
        ]);

        $calc = $pricing->calculate(
            $salon,
            $data['service_ids'],
            $data['coupon_code'] ?? null,
            $request->user()?->id,
            $data['payment_method'] ?? 'pay_at_salon'
        );

        return response()->json([
            'subtotal_inr' => $calc['subtotal_inr'],
            'discount_inr' => $calc['discount_inr'],
            'tax_inr' => $calc['tax_inr'],
            'total_amount_inr' => $calc['total_amount_inr'],
            'payable_now_inr' => $calc['payable_now_inr'],
            'total_duration_minutes' => $calc['total_duration_minutes'],
            'coupon_applied' => $calc['coupon']?->code,
        ]);
    }

    public function reserveSlot(
        Request $request,
        string $slug,
        PricingService $pricing,
        SlotReservationService $reservations,
        RazorpayService $razorpay
    ): JsonResponse {
        $salon = Salon::where('slug', $slug)->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'string'],
            'service_ids' => ['required', 'array', 'min:1'],
            'worker_id' => ['nullable', 'integer'],
            'coupon_code' => ['nullable', 'string'],
            'payment_method' => ['required', 'in:razorpay_full,razorpay_advance,pay_at_salon'],
        ]);

        $calc = $pricing->calculate(
            $salon,
            $data['service_ids'],
            $data['coupon_code'] ?? null,
            $request->user()?->id,
            $data['payment_method']
        );

        $startAt = Carbon::parse($data['booking_date'] . ' ' . $data['start_time']);
        $endAt = $startAt->copy()->addMinutes($calc['total_duration_minutes']);

        $res = $reservations->reserve(
            $salon,
            $data['worker_id'] ?? null,
            $startAt,
            $endAt,
            $request->session()->getId(),
            $request->user()?->id
        );

        $order = null;
        if ($calc['payable_now_inr'] > 0) {
            $order = $razorpay->createOrder($calc['payable_now_inr'], 'res_' . $res->id);
        }

        return response()->json([
            'reservation_id' => $res->id,
            'expires_at' => $res->expires_at->toIso8601String(),
            'razorpay_order' => $order,
            'payable_now_inr' => $calc['payable_now_inr'],
        ]);
    }

    public function store(
        Request $request,
        string $slug,
        BookingService $bookingService,
        RazorpayService $razorpay,
        OtpService $otpService
    ): RedirectResponse {
        $salon = Salon::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $rules = [
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'string'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer'],
            'worker_id' => ['nullable', 'integer'],
            'coupon_code' => ['nullable', 'string'],
            'payment_method' => ['required', 'in:razorpay_full,razorpay_advance,pay_at_salon'],
            'notes' => ['nullable', 'string', 'max:500'],
            'razorpay_order_id' => ['nullable', 'string'],
            'razorpay_payment_id' => ['nullable', 'string'],
            'razorpay_signature' => ['nullable', 'string'],
        ];

        if (! $request->user()) {
            $rules['customer_phone'] = ['required', 'string', 'min:10', 'max:20'];
            $rules['customer_name'] = ['nullable', 'string', 'max:120'];
        }

        $data = $request->validate($rules);

        if (in_array($data['payment_method'], ['razorpay_full', 'razorpay_advance'], true) && ! empty($data['razorpay_signature'])) {
            $valid = $razorpay->verifySignature(
                (string) $data['razorpay_order_id'],
                (string) $data['razorpay_payment_id'],
                (string) $data['razorpay_signature']
            );
            if (! $valid) {
                return back()->withErrors(['payment_method' => 'Payment signature verification failed.']);
            }
        }

        $customer = $request->user();
        if (! $customer) {
            $customer = $otpService->findOrCreateCustomerByPhone(
                $data['customer_phone'],
                $data['customer_name'] ?? null
            );
            Auth::login($customer);
        }

        $booking = $bookingService->createBooking(
            $customer,
            $salon,
            $data,
            $request->session()->getId(),
            $request->session()->get('qr_attribution')
        );

        $request->session()->forget('qr_attribution');
        $request->session()->put('last_booking_code', $booking->booking_code);

        return redirect()->route('booking.confirmation', ['code' => $booking->booking_code])
            ->with('success', __('salonhub.booking.confirmed_title'));
    }

    public function confirmation(Request $request, string $code): Response
    {
        $booking = Booking::where('booking_code', $code)
            ->with(['salon', 'worker', 'services', 'customer'])
            ->firstOrFail();

        if ($request->session()->get('last_booking_code') !== $booking->booking_code) {
            $this->authorize('view', $booking);
        }

        return Inertia::render('Marketplace/BookingConfirmation', [
            'booking' => $booking,
        ]);
    }
}
