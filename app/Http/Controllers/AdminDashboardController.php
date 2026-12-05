<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\City;
use App\Models\CmsPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Payout;
use App\Models\Review;
use App\Models\Salon;
use App\Models\SalonHour;
use App\Models\SalonQrCode;
use App\Models\SalonQrScan;
use App\Models\SalonService;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Setting;
use App\Models\User;
use App\Models\VendorEarning;
use App\Models\Worker;
use App\Models\WorkerSchedule;
use App\Services\BookingService;
use App\Services\GoogleMapsReviewService;
use App\Services\QrAttributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $salons = Salon::with(['owner:id,name,email,phone', 'qrCode'])
            ->withCount(['bookings', 'services', 'workers', 'qrScans'])
            ->latest()
            ->get();

        $bookings = Booking::with(['salon:id,name_en,name_hi', 'customer:id,name,email,phone', 'worker:id,name'])
            ->latest()
            ->limit(150)
            ->get();

        $services = SalonService::with(
            Schema::hasTable('service_types')
                ? ['salon:id,name_en,name_hi', 'category:id,name_en,name_hi', 'serviceType:id,name_en,name_hi']
                : ['salon:id,name_en,name_hi', 'category:id,name_en,name_hi']
        )
            ->latest()
            ->get();

        $workers = Worker::with('salon:id,name_en,name_hi')
            ->latest()
            ->get();

        $qrCodes = SalonQrCode::with('salon:id,name_en,name_hi,slug,city')
            ->withCount('scans')
            ->withCount(['bookings as qr_bookings_count' => fn ($q) => $q->where('booking_source', 'qr')])
            ->withSum(['bookings as qr_revenue_sum' => fn ($q) => $q->where('booking_source', 'qr')->where('status', '!=', 'cancelled')], 'total_amount_inr')
            ->get();

        $totalScans = SalonQrScan::count();
        $totalQrBookings = Booking::where('booking_source', 'qr')->count();

        return Inertia::render('Admin/Dashboard', [
            'salons' => $salons,
            'vendors' => User::where('role', 'vendor')->withCount('ownedSalons')->latest()->get(),
            'customers' => User::where('role', 'customer')->withCount('bookings')->latest()->limit(150)->get(),
            'bookings' => $bookings,
            'services' => $services,
            'workers' => $workers,
            'qrCodes' => $qrCodes,
            'categories' => ServiceCategory::orderBy('sort_order')->get(),
            'serviceTypes' => Schema::hasTable('service_types')
                ? ServiceType::orderBy('sort_order')->get()
                : collect(),
            'cities' => City::orderBy('sort_order')->get(),
            'coupons' => Coupon::latest()->get(),
            'cmsPages' => CmsPage::all(),
            'faqs' => Faq::orderBy('sort_order')->get(),
            'reviews' => Review::with(['customer:id,name', 'salon:id,name_en,name_hi'])->latest()->limit(100)->get(),
            'payouts' => Payout::with('salon:id,name_en,name_hi')->latest()->get(),
            'settings' => Setting::pluck('value', 'key'),
            'stats' => [
                'total_salons' => $salons->count(),
                'active_salons' => $salons->where('status', 'active')->count(),
                'pending_salons' => $salons->where('status', 'pending')->count(),
                'total_customers' => User::where('role', 'customer')->count(),
                'total_bookings' => Booking::count(),
                'total_gmv' => Booking::where('status', '!=', 'cancelled')->sum('total_amount_inr'),
                'platform_commission' => VendorEarning::sum('commission_amount_inr'),
                'vendor_net_earnings' => VendorEarning::sum('net_earning_inr'),
                'total_qr_scans' => $totalScans,
                'total_qr_bookings' => $totalQrBookings,
                'qr_conversion_rate' => $totalScans > 0 ? round(($totalQrBookings / $totalScans) * 100, 1) : 0,
            ],
        ]);
    }

    // --- Salons CRUD ---

    public function storeSalon(Request $request, QrAttributionService $qrService): RedirectResponse
    {
        $data = $request->validate([
            'owner_id' => ['required', 'exists:users,id'],
            'name_en' => ['required', 'string', 'max:180'],
            'name_hi' => ['required', 'string', 'max:180'],
            'description_en' => ['nullable', 'string'],
            'description_hi' => ['nullable', 'string'],
            'salon_type' => ['required', 'in:unisex,women,men,spa,beauty_parlour,hair_salon'],
            'phone' => ['required', 'string', 'max:24'],
            'email' => ['nullable', 'email'],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'pin_code' => ['required', 'string', 'max:12'],
            'commission_rate_pct' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'status' => ['required', 'in:pending,active,rejected,suspended'],
            'is_verified' => ['boolean'],
        ]);

        $salon = Salon::create(array_merge($data, [
            'slug' => Str::slug($data['name_en']) . '-' . Str::lower(Str::random(4)),
            'commission_rate_pct' => $data['commission_rate_pct'] ?? 10.00,
            'is_verified' => $data['is_verified'] ?? true,
        ]));

        for ($d = 0; $d <= 6; $d++) {
            SalonHour::create(['salon_id' => $salon->id, 'day_of_week' => $d]);
        }

        if ($salon->status === 'active') {
            $qrService->ensureQrForSalon($salon);
        }

        return back()->with('success', 'Salon created.');
    }

    public function updateSalon(Request $request, Salon $salon, QrAttributionService $qrService): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:180'],
            'name_hi' => ['required', 'string', 'max:180'],
            'description_en' => ['nullable', 'string'],
            'description_hi' => ['nullable', 'string'],
            'salon_type' => ['required', 'in:unisex,women,men,spa,beauty_parlour,hair_salon'],
            'phone' => ['required', 'string', 'max:24'],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'pin_code' => ['required', 'string', 'max:12'],
            'commission_rate_pct' => ['required', 'numeric', 'min:0', 'max:50'],
            'status' => ['required', 'in:pending,active,rejected,suspended'],
            'is_verified' => ['boolean'],
            'is_featured' => ['boolean'],
        ]);

        $salon->update($data);

        if ($salon->status === 'active') {
            $qrService->ensureQrForSalon($salon);
        }

        return back()->with('success', 'Salon details updated.');
    }

    public function deleteSalon(Salon $salon): RedirectResponse
    {
        $salon->delete();
        return back()->with('success', 'Salon deleted.');
    }

    public function updateSalonStatus(Request $request, Salon $salon, QrAttributionService $qrService): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,active,rejected,suspended'],
            'is_verified' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'commission_rate_pct' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $salon->update(array_filter($data, fn ($v) => $v !== null));

        if ($salon->status === 'active') {
            $qrService->ensureQrForSalon($salon);
        }

        return back()->with('success', 'Salon updated.');
    }

    // --- Services CRUD (Across All Salons) ---

    public function storeService(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'salon_id' => ['required', 'exists:salons,id'],
            'category_id' => ['required', 'exists:service_categories,id'],
            'service_type_id' => ['nullable', 'exists:service_types,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_hi' => ['required', 'string', 'max:160'],
            'price_inr' => ['required', 'integer', 'min:50'],
            'discounted_price_inr' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:480'],
        ]);

        $service = SalonService::create(array_merge($data, ['is_active' => true]));
        $service->salon->refreshStartingPrice();

        return back()->with('success', 'Service added.');
    }

    public function updateService(Request $request, SalonService $service): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_hi' => ['required', 'string', 'max:160'],
            'price_inr' => ['required', 'integer', 'min:50'],
            'discounted_price_inr' => ['nullable', 'integer', 'min:1'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:480'],
            'is_active' => ['boolean'],
        ]);

        $service->update($data);
        $service->salon->refreshStartingPrice();

        return back()->with('success', 'Service updated.');
    }

    public function deleteService(SalonService $service): RedirectResponse
    {
        $salon = $service->salon;
        $service->delete();
        $salon?->refreshStartingPrice();

        return back()->with('success', 'Service deleted.');
    }

    // --- Workers CRUD (Across All Salons) ---

    public function storeWorker(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'salon_id' => ['required', 'exists:salons,id'],
            'name' => ['required', 'string', 'max:140'],
            'phone' => ['nullable', 'string', 'max:24'],
            'designation_en' => ['required', 'string', 'max:120'],
            'designation_hi' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $worker = Worker::create(array_merge($data, ['is_active' => true]));
        for ($d = 0; $d <= 6; $d++) {
            WorkerSchedule::create(['worker_id' => $worker->id, 'day_of_week' => $d]);
        }

        return back()->with('success', 'Worker added.');
    }

    public function updateWorker(Request $request, Worker $worker): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'phone' => ['nullable', 'string', 'max:24'],
            'designation_en' => ['required', 'string', 'max:120'],
            'designation_hi' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $worker->update($data);
        return back()->with('success', 'Worker updated.');
    }

    public function deleteWorker(Worker $worker): RedirectResponse
    {
        $worker->delete();
        return back()->with('success', 'Worker deleted.');
    }

    // --- Users (Vendors & Customers) CRUD ---

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:vendor,customer,worker'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        return back()->with('success', 'User created.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return back()->withErrors(['user' => 'Cannot modify Super Admin here.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:vendor,customer,worker'],
            'is_active' => ['boolean'],
        ]);

        $user->update($data);
        return back()->with('success', 'User updated.');
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return back()->withErrors(['user' => 'Cannot delete Super Admin.']);
        }
        $user->delete();
        return back()->with('success', 'User deleted.');
    }

    public function toggleUserStatus(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return back()->withErrors(['user' => 'Cannot suspend Super Admin.']);
        }
        $user->update(['is_active' => ! $user->is_active]);
        return back()->with('success', 'User status updated.');
    }

    public function impersonateVendor(Request $request, User $user): RedirectResponse
    {
        if ($user->role !== 'vendor') {
            return back()->withErrors(['user' => 'Only vendor accounts can be impersonated.']);
        }

        $admin = $request->user();
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'vendor_impersonation_started',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        $request->session()->put('impersonator_admin_id', $admin->id);
        Auth::login($user);

        return redirect('/vendor/dashboard')->with('success', "Logged in as vendor: {$user->name}");
    }

    // --- Bookings Management ---

    public function updateBookingStatus(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,arrived,in_service,completed,cancelled,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $bookingService->transitionStatus($booking, $data['status'], $request->user(), $data['note'] ?? 'Updated by Super Admin');
        return back()->with('success', 'Booking status updated.');
    }

    // --- QR Management ---

    public function toggleQr(SalonQrCode $qrCode): RedirectResponse
    {
        $qrCode->update(['is_active' => ! $qrCode->is_active]);
        return back()->with('success', 'QR code status updated.');
    }

    public function regenerateQr(SalonQrCode $qrCode, QrAttributionService $qrService): RedirectResponse
    {
        $qrService->regenerateQr($qrCode->salon);
        return back()->with('success', 'QR code regenerated.');
    }

    // --- Master Data, CMS, Coupons, Settings ---

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'global_commission_pct' => ['required', 'numeric', 'min:0', 'max:50'],
            'gst_tax_pct' => ['required', 'numeric', 'min:0', 'max:30'],
            'reservation_hold_minutes' => ['required', 'integer', 'min:5', 'max:30'],
        ]);

        foreach ($data as $k => $v) {
            Setting::setValue($k, $v, 'finance');
        }

        return back()->with('success', 'Platform settings updated.');
    }

    public function storeCity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:100'],
            'name_hi' => ['required', 'string', 'max:100'],
            'state_en' => ['nullable', 'string', 'max:100'],
        ]);
        City::create($data);
        return back()->with('success', 'City added.');
    }

    public function deleteCity(City $city): RedirectResponse
    {
        $city->delete();
        return back()->with('success', 'City removed.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['nullable', 'string', 'max:80', 'unique:service_categories,slug'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_hi' => ['required', 'string', 'max:120'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name_en']);
        if (ServiceCategory::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        ServiceCategory::create([
            'slug' => $slug,
            'name_en' => $data['name_en'],
            'name_hi' => $data['name_hi'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Service type/category added.');
    }

    public function updateCategory(Request $request, ServiceCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_hi' => ['required', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ]);
        $category->update($data);
        return back()->with('success', 'Service type/category updated.');
    }

    public function toggleCategory(ServiceCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);
        return back()->with('success', 'Service type/category status updated.');
    }

    public function deleteCategory(ServiceCategory $category): RedirectResponse
    {
        $category->delete();
        return back()->with('success', 'Category deleted.');
    }

    public function storeServiceType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['nullable', 'string', 'max:80', 'unique:service_types,slug'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_hi' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name_en']);
        if (ServiceType::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        ServiceType::create([
            'slug' => $slug,
            'name_en' => $data['name_en'],
            'name_hi' => $data['name_hi'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Service type created.');
    }

    public function updateServiceType(Request $request, ServiceType $serviceType): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_hi' => ['required', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ]);
        $serviceType->update($data);
        return back()->with('success', 'Service type updated.');
    }

    public function toggleServiceType(ServiceType $serviceType): RedirectResponse
    {
        $serviceType->update(['is_active' => ! $serviceType->is_active]);
        return back()->with('success', 'Service type status updated.');
    }

    public function deleteServiceType(ServiceType $serviceType): RedirectResponse
    {
        $serviceType->delete();
        return back()->with('success', 'Service type deleted.');
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'title_en' => ['required', 'string', 'max:160'],
            'title_hi' => ['required', 'string', 'max:160'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'min_order_inr' => ['required', 'integer', 'min:0'],
        ]);
        $data['code'] = strtoupper($data['code']);
        Coupon::create($data);
        return back()->with('success', 'Coupon created.');
    }

    public function toggleCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);
        return back()->with('success', 'Coupon status updated.');
    }

    public function deleteCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();
        return back()->with('success', 'Coupon deleted.');
    }

    public function storeCmsPage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:100', 'unique:cms_pages,slug'],
            'title_en' => ['required', 'string', 'max:180'],
            'title_hi' => ['required', 'string', 'max:180'],
            'content_en' => ['required', 'string'],
            'content_hi' => ['required', 'string'],
        ]);
        CmsPage::create($data);
        return back()->with('success', 'CMS page created.');
    }

    public function updateCmsPage(Request $request, CmsPage $cmsPage): RedirectResponse
    {
        $data = $request->validate([
            'title_en' => ['required', 'string', 'max:180'],
            'title_hi' => ['required', 'string', 'max:180'],
            'content_en' => ['required', 'string'],
            'content_hi' => ['required', 'string'],
            'is_active' => ['boolean'],
        ]);
        $cmsPage->update($data);
        return back()->with('success', 'CMS page updated.');
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question_en' => ['required', 'string', 'max:255'],
            'question_hi' => ['required', 'string', 'max:255'],
            'answer_en' => ['required', 'string'],
            'answer_hi' => ['required', 'string'],
        ]);
        Faq::create($data);
        return back()->with('success', 'FAQ added.');
    }

    public function deleteFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();
        return back()->with('success', 'FAQ deleted.');
    }

    public function moderateReview(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:published,reported,hidden']]);
        $review->update($data);
        return back()->with('success', 'Review status updated.');
    }

    public function deleteReview(Review $review): RedirectResponse
    {
        $review->delete();
        return back()->with('success', 'Review deleted.');
    }

    public function processPayout(Salon $salon): RedirectResponse
    {
        $available = VendorEarning::where('salon_id', $salon->id)
            ->where('status', 'available')
            ->get();

        if ($available->isEmpty()) {
            return back()->withErrors(['payout' => 'No available earnings to settle for this salon.']);
        }

        $totalNet = (int) $available->sum('net_earning_inr');
        $payout = Payout::create([
            'salon_id' => $salon->id,
            'amount_inr' => $totalNet,
            'reference_no' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
            'status' => 'processed',
            'paid_at' => now(),
        ]);

        VendorEarning::whereIn('id', $available->pluck('id'))->update([
            'payout_id' => $payout->id,
            'status' => 'paid',
        ]);

        return back()->with('success', "Payout of ₹{$totalNet} processed ({$payout->reference_no}).");
    }

    public function syncGoogleReviews(Request $request, Salon $salon, GoogleMapsReviewService $googleService): RedirectResponse
    {
        $data = $request->validate([
            'google_place_id' => ['nullable', 'string', 'max:160'],
        ]);

        $res = $googleService->syncForSalon($salon, $data['google_place_id'] ?? null);

        return back()->with('success', "Synced {$res['synced']} Google Maps reviews for {$salon->name_en}.");
    }

    public function exportBookingsCsv(): StreamedResponse
    {
        $bookings = Booking::with(['salon:id,name_en', 'customer:id,name,email', 'worker:id,name'])->latest()->get();

        return response()->streamDownload(function () use ($bookings) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Booking Code', 'Salon', 'Customer', 'Stylist', 'Date', 'Total INR', 'Status', 'Payment', 'Source']);
            foreach ($bookings as $b) {
                fputcsv($out, [
                    $b->booking_code,
                    $b->salon?->name_en,
                    $b->customer?->name,
                    $b->worker?->name,
                    $b->booking_date?->format('Y-m-d'),
                    $b->total_amount_inr,
                    $b->status,
                    $b->payment_status,
                    $b->booking_source,
                ]);
            }
            fclose($out);
        }, 'salonhub-bookings-export.csv', ['Content-Type' => 'text/csv']);
    }
}
