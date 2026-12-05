<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CustomerAddress;
use App\Models\Favourite;
use App\Models\Review;
use App\Services\BookingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $bookings = Booking::where('customer_id', $user->id)
            ->with(['salon:id,slug,name_en,name_hi,area,city,phone,cover_image_url', 'worker:id,name,designation_en,designation_hi', 'services', 'review'])
            ->orderByDesc('start_at')
            ->get();

        $favourites = Favourite::where('user_id', $user->id)
            ->whereNotNull('salon_id')
            ->with('salon:id,slug,name_en,name_hi,area,city,avg_rating,starting_price_inr,cover_image_url')
            ->get();

        $addresses = CustomerAddress::where('user_id', $user->id)->get();

        $pendingReviewBooking = $bookings->first(
            fn ($b) => $b->status === 'completed' && $b->review === null
        );

        return Inertia::render('Customer/Dashboard', [
            'bookings' => $bookings,
            'favourites' => $favourites,
            'addresses' => $addresses,
            'pendingReviewBooking' => $pendingReviewBooking,
            'reviewBookingId' => $request->query('review_booking') ? (int) $request->query('review_booking') : null,
            'stats' => [
                'total' => $bookings->count(),
                'upcoming' => $bookings->whereIn('status', ['pending', 'confirmed', 'arrived', 'in_service'])->count(),
                'completed' => $bookings->where('status', 'completed')->count(),
                'total_spent' => $bookings->where('status', 'completed')->sum('total_amount_inr'),
            ],
        ]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('cancel', $booking);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $bookingService->cancelBooking($booking, $request->user(), $data['reason'] ?? null);

        return back()->with('success', 'Booking cancelled.');
    }

    public function reschedule(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('view', $booking);
        $data = $request->validate([
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'string'],
        ]);
        $bookingService->rescheduleBooking($booking, $data['booking_date'], $data['start_time'], $request->user());

        return back()->with('success', 'Booking rescheduled.');
    }

    public function storeReview(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('view', $booking);

        if ($booking->status !== 'completed') {
            return back()->withErrors(['review' => 'Only completed bookings can be reviewed.']);
        }
        if ($booking->review()->exists()) {
            return back()->withErrors(['review' => 'You have already reviewed this booking.']);
        }

        $data = $request->validate([
            'salon_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'worker_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            'booking_id' => $booking->id,
            'customer_id' => $request->user()->id,
            'salon_id' => $booking->salon_id,
            'worker_id' => $booking->worker_id,
            'salon_rating' => $data['salon_rating'],
            'worker_rating' => $data['worker_rating'] ?? $data['salon_rating'],
            'comment' => $data['comment'] ?? null,
            'status' => 'published',
        ]);

        // Recalculate real averages
        $salon = $booking->salon;
        $salonReviews = $salon->reviews();
        $salon->update([
            'avg_rating' => round((float) $salonReviews->avg('salon_rating'), 2),
            'total_reviews' => $salonReviews->count(),
        ]);

        if ($booking->worker) {
            $workerReviews = $booking->worker->reviews();
            $booking->worker->update([
                'avg_rating' => round((float) $workerReviews->avg('worker_rating'), 2),
                'total_reviews' => $workerReviews->count(),
            ]);
        }

        return back()->with('success', __('salonhub.customer.review_submitted'));
    }

    public function downloadInvoice(Request $request, Booking $booking): HttpResponse
    {
        $this->authorize('view', $booking);
        $booking->load(['salon', 'worker', 'services', 'customer']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'booking' => $booking,
            'locale' => app()->getLocale(),
        ]);

        return $pdf->download("SalonHub-Invoice-{$booking->booking_code}.pdf");
    }

    public function toggleFavourite(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'salon_id' => ['required', 'integer', 'exists:salons,id'],
        ]);

        $existing = Favourite::where('user_id', $request->user()->id)
            ->where('salon_id', $data['salon_id'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            Favourite::create([
                'user_id' => $request->user()->id,
                'salon_id' => $data['salon_id'],
            ]);
        }

        return back();
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:80'],
            'pin_code' => ['nullable', 'string', 'max:12'],
        ]);

        CustomerAddress::create(array_merge($data, ['user_id' => $request->user()->id]));
        return back()->with('success', 'Address saved.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $request->user()->update($data);
        return back()->with('success', 'Profile updated.');
    }
}
