<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Salon;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\QrAttributionService;
use App\Services\SalonQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function salons(Request $request, SalonQueryService $queryService): JsonResponse
    {
        $filters = $request->all();
        return response()->json($queryService->search($filters, (int) $request->query('per_page', 12)));
    }

    public function salonDetail(string $slug): JsonResponse
    {
        $salon = Salon::where('slug', $slug)
            ->where('status', 'active')
            ->with(['hours', 'activeServices.category', 'activeWorkers', 'reviews.customer:id,name', 'qrCode'])
            ->firstOrFail();

        return response()->json(['data' => $salon]);
    }

    public function availability(Request $request, string $slug, AvailabilityService $availability): JsonResponse
    {
        $salon = Salon::where('slug', $slug)->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'service_ids' => ['required', 'array', 'min:1'],
            'worker_id' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'slots' => $availability->getAvailableSlots($salon, $data['date'], $data['service_ids'], $data['worker_id'] ?? null),
        ]);
    }

    public function salonQr(string $slug, QrAttributionService $qrService): JsonResponse
    {
        $salon = Salon::where('slug', $slug)->where('status', 'active')->firstOrFail();
        $qr = $qrService->ensureQrForSalon($salon);

        return response()->json([
            'qr_code_code' => $qr->qr_code_code,
            'target_url' => $qr->target_url,
            'is_active' => $qr->is_active,
        ]);
    }

    public function customerBookings(Request $request): JsonResponse
    {
        $bookings = Booking::where('customer_id', $request->user()->id)
            ->with(['salon:id,slug,name_en,name_hi', 'worker:id,name', 'services'])
            ->latest()
            ->paginate(15);

        return response()->json($bookings);
    }

    public function cancelCustomerBooking(Request $request, Booking $booking, BookingService $bookingService): JsonResponse
    {
        $this->authorize('cancel', $booking);
        $updated = $bookingService->cancelBooking($booking, $request->user(), $request->input('reason'));
        return response()->json(['data' => $updated]);
    }

    public function vendorBookings(Request $request): JsonResponse
    {
        $salon = Salon::where('owner_id', $request->user()->id)->firstOrFail();
        $bookings = Booking::where('salon_id', $salon->id)
            ->with(['customer:id,name,phone', 'worker:id,name', 'services'])
            ->latest()
            ->paginate(20);

        return response()->json($bookings);
    }

    public function razorpayWebhook(Request $request): JsonResponse
    {
        $secret = config('services.razorpay.webhook_secret');
        if ($secret) {
            $sig = $request->header('X-Razorpay-Signature', '');
            $expected = hash_hmac('sha256', $request->getContent(), $secret);
            if (! hash_equals($expected, $sig)) {
                return response()->json(['message' => 'Invalid webhook signature'], 400);
            }
        }

        $paymentId = $request->input('payload.payment.entity.id');
        if ($paymentId) {
            Payment::where('gateway_payment_id', $paymentId)->update([
                'status' => 'paid',
                'payload_json' => $request->all(),
            ]);
        }

        return response()->json(['status' => 'ok']);
    }
}
