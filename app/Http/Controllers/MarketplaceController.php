<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\City;
use App\Models\CmsPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Favourite;
use App\Models\Review;
use App\Models\Salon;
use App\Models\ServiceCategory;
use App\Services\QrAttributionService;
use App\Services\SalonQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class MarketplaceController extends Controller
{
    public function home(Request $request, SalonQueryService $queryService): Response
    {
        $filters = $request->only([
            'q', 'city', 'area', 'pin_code', 'lat', 'lng', 'distance',
            'salon_type', 'category', 'min_rating', 'min_price', 'max_price',
            'has_offers', 'open_now', 'sort',
        ]);

        $salons = $queryService->search($filters, 12);

        $topRated = Salon::where('status', 'active')
            ->orderByDesc('avg_rating')
            ->limit(4)
            ->get();

        $recentlyAdded = Salon::where('status', 'active')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        return Inertia::render('Marketplace/Home', [
            'salons' => $salons,
            'topRated' => $topRated,
            'recentlyAdded' => $recentlyAdded,
            'categories' => ServiceCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'cities' => City::where('is_active', true)->orderBy('sort_order')->get(),
            'offers' => Coupon::where('is_active', true)->whereNull('salon_id')->limit(3)->get(),
            'testimonials' => Review::with(['customer:id,name', 'salon:id,name_en,name_hi,slug'])
                ->where('status', 'published')
                ->where('salon_rating', '>=', 4)
                ->latest()
                ->limit(3)
                ->get(),
            'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->get(),
            'filters' => $filters,
        ]);
    }

    public function showSalon(Request $request, string $slug, QrAttributionService $qrService): Response
    {
        $relations = [
            'images',
            'hours',
            'activeServices.category',
            'activeServices.workers:id',
            'activeWorkers.services:id',
            'activeWorkers.schedules',
            'reviews.customer:id,name',
            'reviews.worker:id,name',
            'qrCode',
        ];
        if (Schema::hasTable('service_types')) {
            $relations[] = 'activeServices.serviceType';
        }
        if (Schema::hasTable('google_reviews')) {
            $relations[] = 'googleReviews';
        }

        $salon = Salon::where('slug', $slug)
            ->where('status', 'active')
            ->with($relations)
            ->firstOrFail();

        if ($request->query('source') === 'qr') {
            $qrService->trackScan($salon, $request->query('qr'), $request);
        }

        $isFavourite = $request->user()
            ? Favourite::where('user_id', $request->user()->id)->where('salon_id', $salon->id)->exists()
            : false;

        $eligibleReviewBooking = $request->user()
            ? Booking::where('customer_id', $request->user()->id)
                ->where('salon_id', $salon->id)
                ->where('status', 'completed')
                ->whereDoesntHave('review')
                ->latest('end_at')
                ->first(['id', 'booking_code', 'salon_id', 'worker_id'])
            : null;

        return Inertia::render('Marketplace/SalonProfile', [
            'salon' => $salon,
            'isFavourite' => $isFavourite,
            'eligibleReviewBooking' => $eligibleReviewBooking,
            'activeCoupons' => Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('salon_id')->orWhere('salon_id', $salon->id))
                ->get(),
        ]);
    }

    public function cmsPage(string $slug): Response
    {
        $page = CmsPage::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return Inertia::render('Marketplace/CmsPage', ['page' => $page]);
    }
}
