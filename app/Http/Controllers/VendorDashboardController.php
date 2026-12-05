<?php

namespace App\Http\Controllers;

use App\Models\BlockedSlot;
use App\Models\Booking;
use App\Models\Salon;
use App\Models\SalonHour;
use App\Models\SalonImage;
use App\Models\SalonQrScan;
use App\Models\SalonService;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\VendorEarning;
use App\Models\Worker;
use App\Models\WorkerSchedule;
use App\Services\BookingService;
use App\Services\GoogleMapsReviewService;
use App\Services\QrAttributionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class VendorDashboardController extends Controller
{
    protected function resolveVendorSalon(Request $request): Salon
    {
        return Salon::where('owner_id', $request->user()->id)->firstOrFail();
    }

    public function index(Request $request, QrAttributionService $qrService): Response
    {
        $salon = $this->resolveVendorSalon($request);
        $salon->load(['hours', 'images', 'qrCode']);
        $qr = $qrService->ensureQrForSalon($salon);

        $bookings = Booking::where('salon_id', $salon->id)
            ->with(['customer:id,name,phone,email', 'worker:id,name', 'services'])
            ->orderByDesc('start_at')
            ->get();

        $services = SalonService::where('salon_id', $salon->id)
            ->with(Schema::hasTable('service_types') ? ['category', 'serviceType'] : ['category'])
            ->get();
        $workers = Worker::where('salon_id', $salon->id)->with(['services:id', 'schedules'])->get();
        $blockedSlots = BlockedSlot::where('salon_id', $salon->id)->where('blocked_date', '>=', now()->toDateString())->get();
        $earnings = VendorEarning::where('salon_id', $salon->id)->with('booking:id,booking_code,booking_date,payment_method')->latest()->get();

        $qrScansCount = SalonQrScan::where('salon_id', $salon->id)->count();
        $qrBookings = $bookings->where('booking_source', 'qr');
        $qrBookingsCount = $qrBookings->count();
        $qrRevenue = $qrBookings->where('status', '!=', 'cancelled')->sum('total_amount_inr');
        $qrConversion = $qrScansCount > 0 ? round(($qrBookingsCount / $qrScansCount) * 100, 1) : 0;

        return Inertia::render('Vendor/Dashboard', [
            'salon' => $salon,
            'qrCode' => $qr,
            'qrSvg' => $qrService->generateSvg($qr, 220),
            'bookings' => $bookings,
            'services' => $services,
            'workers' => $workers,
            'blockedSlots' => $blockedSlots,
            'categories' => ServiceCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'serviceTypes' => Schema::hasTable('service_types')
                ? ServiceType::where('is_active', true)->orderBy('sort_order')->get()
                : collect(),
            'earnings' => $earnings,
            'stats' => [
                'total_bookings' => $bookings->count(),
                'todays_bookings' => $bookings->filter(fn ($b) => $b->booking_date->isToday())->count(),
                'upcoming_bookings' => $bookings->whereIn('status', ['pending', 'confirmed', 'arrived', 'in_service'])->count(),
                'completed_bookings' => $bookings->where('status', 'completed')->count(),
                'total_revenue' => $earnings->sum('gross_amount_inr'),
                'net_earnings' => $earnings->sum('net_earning_inr'),
                'commission_paid' => $earnings->sum('commission_amount_inr'),
                'qr_scans' => $qrScansCount,
                'qr_bookings' => $qrBookingsCount,
                'qr_conversion' => $qrConversion,
                'qr_revenue' => $qrRevenue,
            ],
        ]);
    }

    public function updateSalon(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $this->authorize('update', $salon);

        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:180'],
            'name_hi' => ['required', 'string', 'max:180'],
            'description_en' => ['nullable', 'string'],
            'description_hi' => ['nullable', 'string'],
            'salon_type' => ['required', 'in:unisex,women,men,spa,beauty_parlour,hair_salon'],
            'phone' => ['required', 'string', 'max:24'],
            'email' => ['nullable', 'email', 'max:160'],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'pin_code' => ['required', 'string', 'max:12'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'cover_image_url' => ['nullable', 'string', 'max:500'],
            'logo_url' => ['nullable', 'string', 'max:500'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'policies_en' => ['nullable', 'string'],
            'policies_hi' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('salons/banners', 'public');
            $data['cover_image_url'] = '/storage/' . $path;
        }
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('salons/logos', 'public');
            $data['logo_url'] = '/storage/' . $path;
        }
        unset($data['cover_image'], $data['logo']);

        $salon->update($data);
        return back()->with('success', 'Salon profile & banner updated.');
    }

    public function updateHours(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $this->authorize('update', $salon);

        $data = $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'hours.*.open_time' => ['required', 'string'],
            'hours.*.close_time' => ['required', 'string'],
            'hours.*.is_closed' => ['boolean'],
        ]);

        foreach ($data['hours'] as $h) {
            SalonHour::updateOrCreate(
                ['salon_id' => $salon->id, 'day_of_week' => $h['day_of_week']],
                [
                    'open_time' => $h['open_time'],
                    'close_time' => $h['close_time'],
                    'is_closed' => (bool) ($h['is_closed'] ?? false),
                ]
            );
        }

        return back()->with('success', 'Opening hours updated.');
    }

    public function storeGalleryImage(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $this->authorize('update', $salon);

        $data = $request->validate([
            'image' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'caption_en' => ['nullable', 'string', 'max:160'],
            'caption_hi' => ['nullable', 'string', 'max:160'],
        ]);

        $url = $data['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $url = '/storage/' . $request->file('image')->store('salons/gallery', 'public');
        }

        if (! $url) {
            return back()->withErrors(['image' => 'Please upload an image or provide an image URL.']);
        }

        SalonImage::create([
            'salon_id' => $salon->id,
            'image_url' => $url,
            'caption_en' => $data['caption_en'] ?? null,
            'caption_hi' => $data['caption_hi'] ?? null,
            'sort_order' => $salon->images()->count() + 1,
        ]);

        return back()->with('success', 'Gallery image added.');
    }

    public function deleteGalleryImage(Request $request, SalonImage $image): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        abort_unless($image->salon_id === $salon->id, 403);
        $image->delete();

        return back()->with('success', 'Gallery image removed.');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $data = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'service_type_id' => ['nullable', 'exists:service_types,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_hi' => ['required', 'string', 'max:160'],
            'description_en' => ['nullable', 'string'],
            'description_hi' => ['nullable', 'string'],
            'price_inr' => ['required', 'integer', 'min:50'],
            'discounted_price_inr' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:480'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:60'],
        ]);

        SalonService::create(array_merge($data, [
            'salon_id' => $salon->id,
            'buffer_minutes' => $data['buffer_minutes'] ?? 0,
            'is_active' => true,
        ]));
        $salon->refreshStartingPrice();

        return back()->with('success', 'Service added.');
    }

    public function updateService(Request $request, SalonService $service): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        abort_unless($service->salon_id === $salon->id, 403);

        $data = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'service_type_id' => ['nullable', 'exists:service_types,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_hi' => ['required', 'string', 'max:160'],
            'price_inr' => ['required', 'integer', 'min:50'],
            'discounted_price_inr' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:480'],
            'is_active' => ['boolean'],
        ]);

        $service->update($data);
        $salon->refreshStartingPrice();

        return back()->with('success', 'Service updated.');
    }

    public function deleteService(Request $request, SalonService $service): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        abort_unless($service->salon_id === $salon->id, 403);
        $service->delete();
        $salon->refreshStartingPrice();

        return back()->with('success', 'Service removed.');
    }

    public function storeWorker(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'phone' => ['nullable', 'string', 'max:24'],
            'photo_url' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'designation_en' => ['required', 'string', 'max:120'],
            'designation_hi' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'specialization_en' => ['nullable', 'string', 'max:180'],
            'specialization_hi' => ['nullable', 'string', 'max:180'],
            'service_ids' => ['nullable', 'array'],
        ]);

        $photoUrl = $data['photo_url'] ?? null;
        if ($request->hasFile('photo')) {
            $photoUrl = '/storage/' . $request->file('photo')->store('salons/workers', 'public');
        }

        $worker = Worker::create([
            'salon_id' => $salon->id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'photo_url' => $photoUrl,
            'designation_en' => $data['designation_en'],
            'designation_hi' => $data['designation_hi'],
            'experience_years' => $data['experience_years'],
            'specialization_en' => $data['specialization_en'] ?? null,
            'specialization_hi' => $data['specialization_hi'] ?? null,
            'is_active' => true,
        ]);

        if (! empty($data['service_ids'])) {
            $validIds = SalonService::where('salon_id', $salon->id)->whereIn('id', $data['service_ids'])->pluck('id');
            $worker->services()->sync($validIds);
        }

        for ($d = 0; $d <= 6; $d++) {
            WorkerSchedule::create(['worker_id' => $worker->id, 'day_of_week' => $d]);
        }

        return back()->with('success', 'Stylist added.');
    }

    public function updateWorker(Request $request, Worker $worker): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        abort_unless($worker->salon_id === $salon->id, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'designation_en' => ['required', 'string', 'max:120'],
            'designation_hi' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $worker->update($data);
        return back()->with('success', 'Stylist updated.');
    }

    public function storeBlockedSlot(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $data = $request->validate([
            'worker_id' => ['nullable', 'integer'],
            'blocked_date' => ['required', 'date'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:180'],
        ]);

        if (! empty($data['worker_id'])) {
            abort_unless(Worker::where('salon_id', $salon->id)->where('id', $data['worker_id'])->exists(), 403);
        }

        BlockedSlot::create(array_merge($data, ['salon_id' => $salon->id]));
        return back()->with('success', 'Slot blocked.');
    }

    public function updateBookingStatus(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $this->authorize('manageVendor', $booking);

        $data = $request->validate([
            'status' => ['required', 'in:confirmed,arrived,in_service,completed,cancelled,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $bookingService->transitionStatus($booking, $data['status'], $request->user(), $data['note'] ?? null);
        return back()->with('success', 'Booking status updated.');
    }

    public function regenerateQr(Request $request, QrAttributionService $qrService): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $qrService->regenerateQr($salon);
        return back()->with('success', 'QR code regenerated.');
    }

    public function toggleQr(Request $request): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $qr = $salon->qrCode;
        if ($qr) {
            $qr->update(['is_active' => ! $qr->is_active]);
        }
        return back()->with('success', 'QR status updated.');
    }

    public function downloadQr(Request $request, string $format, QrAttributionService $qrService): HttpResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $qr = $qrService->ensureQrForSalon($salon);
        $svg = $qrService->generateSvg($qr, 320);

        if ($format === 'svg') {
            return response($svg, 200, [
                'Content-Type' => 'image/svg+xml',
                'Content-Disposition' => "attachment; filename=\"{$salon->slug}-qr.svg\"",
            ]);
        }

        $paper = $format === 'a4' ? 'a4' : 'a5';
        $pdf = Pdf::loadView('pdf.qr-stand', [
            'salon' => $salon,
            'qr' => $qr,
            'qrSvgDataUri' => 'data:image/svg+xml;base64,' . base64_encode($svg),
            'paper' => $paper,
        ])->setPaper($paper, 'portrait');

        return $pdf->download("SalonHub-QR-Stand-{$paper}-{$salon->slug}.pdf");
    }

    public function syncGoogleReviews(Request $request, GoogleMapsReviewService $googleService): RedirectResponse
    {
        $salon = $this->resolveVendorSalon($request);
        $this->authorize('update', $salon);

        $data = $request->validate([
            'google_place_id' => ['nullable', 'string', 'max:160'],
        ]);

        $res = $googleService->syncForSalon($salon, $data['google_place_id'] ?? null);

        return back()->with('success', "Synced {$res['synced']} Google Maps reviews (Place ID: {$res['place_id']}).");
    }
}
